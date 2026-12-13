<?php
require 'vendor/autoload.php';

use App\Auth;
use App\View;

$user = Auth::user();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        Auth::saveSettings(
            (int)$user['id'],
            (string)($_POST['bg_color'] ?? ''),
            (string)($_POST['font_color'] ?? '')
        );
        header('Location: settings.php?saved=1');
        exit;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

View::header('Настройки');
?>
<h1>Настройки</h1>
<?php if (isset($_GET['saved'])): ?>
    <p>Настройки сохранены.</p>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <p><b><?= View::e($error) ?></b></p>
<?php endif; ?>
<form method="post">
    <label>Цвет фона<br>
        <input type="color" name="bg_color" value="<?= View::e($user['bg_color']) ?>"></label><br>
    <label>Цвет шрифта<br>
        <input type="color" name="font_color" value="<?= View::e($user['font_color']) ?>"></label><br>
    <button type="submit">Сохранить</button>
</form>
<p><a href="index.php">На главную</a></p>
<?php View::footer();
