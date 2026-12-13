<?php
require 'vendor/autoload.php';

use App\Auth;
use App\View;

if (Auth::user() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        Auth::register(
            (string)($_POST['login'] ?? ''),
            (string)($_POST['password'] ?? ''),
            (string)($_POST['bg_color'] ?? ''),
            (string)($_POST['font_color'] ?? '')
        );
        header('Location: login.php?registered=1');
        exit;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

View::header('Регистрация');
?>
<h1>Регистрация</h1>
<?php if ($error !== ''): ?>
    <p><b><?= View::e($error) ?></b></p>
<?php endif; ?>
<form method="post">
    <label>Логин<br><input name="login" required></label><br>
    <label>Пароль<br><input type="password" name="password" required></label><br>
    <label>Цвет фона<br><input type="color" name="bg_color" value="#ffffff"></label><br>
    <label>Цвет шрифта<br><input type="color" name="font_color" value="#000000"></label><br>
    <button type="submit">Зарегистрироваться</button>
</form>
<p><a href="login.php">Вход</a></p>
<?php View::footer();
