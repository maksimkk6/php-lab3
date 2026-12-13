<?php
require 'vendor/autoload.php';

use App\Auth;

Auth::logout();
header('Location: login.php');
exit;
