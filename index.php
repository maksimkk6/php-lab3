<?php
require 'vendor/autoload.php';

use App\Auth;
use App\View;

$user = Auth::user();
if ($user === null) {
    header('Location: login.php');
    exit;
}

View::header('Главная');
?>
<h1>Привет, <?= View::e($user['login']) ?>!</h1>
<p>Цвет фона: <?= View::e($user['bg_color']) ?>, цвет шрифта: <?= View::e($user['font_color']) ?></p>
<p><a href="settings.php">Настройки</a> | <a href="logout.php">Выйти</a></p>
<?php View::footer();
