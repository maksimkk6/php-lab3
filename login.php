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
        Auth::login((string)($_POST['login'] ?? ''), (string)($_POST['password'] ?? ''));
        header('Location: index.php');
        exit;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

View::header('Вход');
?>
<h1>Вход</h1>
<?php if (isset($_GET['registered'])): ?>
    <p>Регистрация прошла успешно. Войдите.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p><b><?= View::e($error) ?></b></p>
<?php endif; ?>
<form method="post">
    <label>Логин<br><input name="login" required></label><br>
    <label>Пароль<br><input type="password" name="password" required></label><br>
    <button type="submit">Войти</button>
</form>
<p><a href="register.php">Регистрация</a></p>
<?php View::footer();
