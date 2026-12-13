<?php
namespace App;

class View
{
    public static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    // Начало страницы: цвета берутся из cookie-параметров
    public static function header(string $title): void
    {
        [$bg, $font] = Auth::theme();

        echo "<!DOCTYPE html>\n<html lang=\"ru\">\n<head>\n";
        echo "<meta charset=\"utf-8\">\n";
        echo '<title>' . self::e($title) . "</title>\n";
        echo '<style>body { background: ' . $bg . '; color: ' . $font . ';';
        echo ' font-family: Arial, sans-serif; max-width: 480px; margin: 40px auto; }';
        echo " a { color: inherit; } </style>\n";
        echo "</head>\n<body>\n";
    }

    public static function footer(): void
    {
        echo "</body>\n</html>\n";
    }
}
