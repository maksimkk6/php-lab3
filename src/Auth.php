<?php
namespace App;

use PDOException;
use RuntimeException;

class Auth
{
    private const TOKEN_COOKIE = 'auth_token';
    private const TTL = 2592000; // 30 дней

    public const DEFAULT_BG   = '#ffffff';
    public const DEFAULT_FONT = '#000000';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
        }
    }

    public static function validColor(string $color): bool
    {
        return (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $color);
    }

    // Регистрация: параметры настроек сохраняются в БД
    public static function register(string $login, string $password, string $bg, string $font): void
    {
        if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $login)) {
            throw new RuntimeException('Логин: 3-50 символов, латиница, цифры и _');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Пароль должен быть не короче 6 символов');
        }
        if (!self::validColor($bg) || !self::validColor($font)) {
            throw new RuntimeException('Некорректный цвет');
        }

        try {
            $stmt = Db::get()->prepare(
                'INSERT INTO users (login, password_hash, bg_color, font_color)
                 VALUES (:login, :hash, :bg, :font)'
            );
            $stmt->execute([
                ':login' => $login,
                ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                ':bg'    => $bg,
                ':font'  => $font,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('Этот логин уже занят');
            }
            throw $e;
        }
    }

    // Авторизация: сессия + cookie автовхода + cookie настроек
    public static function login(string $login, string $password): void
    {
        $stmt = Db::get()->prepare('SELECT * FROM users WHERE login = :login');
        $stmt->execute([':login' => $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new RuntimeException('Неверный логин или пароль');
        }

        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];

        self::remember((int)$user['id']);
        self::setSettingsCookies($user);
    }

    // Текущий пользователь: по сессии или по cookie автовхода
    public static function user(): ?array
    {
        self::startSession();
        $pdo = Db::get();

        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
            $stmt->execute([':id' => $_SESSION['user_id']]);
            $user = $stmt->fetch();
            if ($user) {
                return $user;
            }
            unset($_SESSION['user_id']);
        }

        $token = $_COOKIE[self::TOKEN_COOKIE] ?? '';
        if (is_string($token) && preg_match('/^[0-9a-f]{64}$/', $token)) {
            $stmt = $pdo->prepare(
                'SELECT * FROM users
                 WHERE remember_token = :t AND remember_expires > NOW()'
            );
            $stmt->execute([':t' => hash('sha256', $token)]);
            $user = $stmt->fetch();
            if ($user) {
                // автоматическая авторизация: сессия продолжается
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                self::setSettingsCookies($user);
                return $user;
            }
        }

        return null;
    }

    public static function saveSettings(int $id, string $bg, string $font): void
    {
        if (!self::validColor($bg) || !self::validColor($font)) {
            throw new RuntimeException('Некорректный цвет');
        }
        $stmt = Db::get()->prepare(
            'UPDATE users SET bg_color = :bg, font_color = :font WHERE id = :id'
        );
        $stmt->execute([':bg' => $bg, ':font' => $font, ':id' => $id]);

        self::setSettingsCookies(['bg_color' => $bg, 'font_color' => $font]);
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            Db::get()->prepare(
                'UPDATE users SET remember_token = NULL, remember_expires = NULL WHERE id = :id'
            )->execute([':id' => $user['id']]);
        }

        $_SESSION = [];
        session_destroy();

        foreach ([self::TOKEN_COOKIE, 'bg_color', 'font_color', session_name()] as $name) {
            setcookie($name, '', ['expires' => time() - 3600, 'path' => '/']);
        }
    }

    // Передача настроек на клиентскую сторону в виде cookie
    public static function setSettingsCookies(array $user): void
    {
        $values = ['bg_color' => $user['bg_color'], 'font_color' => $user['font_color']];
        foreach ($values as $name => $value) {
            setcookie($name, $value, [
                'expires'  => time() + self::TTL,
                'path'     => '/',
                'samesite' => 'Lax',
            ]);
            $_COOKIE[$name] = $value; // чтобы настройки применились сразу
        }
    }

    // Цвета страницы из cookie (с проверкой значений)
    public static function theme(): array
    {
        $bg   = $_COOKIE['bg_color'] ?? '';
        $font = $_COOKIE['font_color'] ?? '';

        return [
            is_string($bg) && self::validColor($bg) ? $bg : self::DEFAULT_BG,
            is_string($font) && self::validColor($font) ? $font : self::DEFAULT_FONT,
        ];
    }

    private static function remember(int $userId): void
    {
        $token = bin2hex(random_bytes(32));

        $stmt = Db::get()->prepare(
            'UPDATE users
             SET remember_token = :t, remember_expires = DATE_ADD(NOW(), INTERVAL 30 DAY)
             WHERE id = :id'
        );
        // в БД хранится только хеш токена
        $stmt->execute([':t' => hash('sha256', $token), ':id' => $userId]);

        setcookie(self::TOKEN_COOKIE, $token, [
            'expires'  => time() + self::TTL,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
