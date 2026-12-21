<?php

if (!\defined('PUN_ROOT')) {
    exit;
}

// Composer
require PUN_PROJECT_ROOT.'vendor/autoload.php';
require PUN_ROOT.'include/functions.php';
require PUN_ROOT.'config.php';

$symbols = \str_split('23456789abcdegikpqsvxyz', 1);
\array_push($symbols, ...$symbols);
\shuffle($symbols);
$captcha_string = $symbols[0].$symbols[1].$symbols[2].$symbols[3].$symbols[4];
$addExtraSymbol = (bool) \random_int(0, 1);
$width = 110;
if ($addExtraSymbol) {
    $width = 130;
    $captcha_string .= $symbols[5];
}

\pun_captcha_set($captcha_string);

$builder = new Gregwar\Captcha\CaptchaBuilder($captcha_string);
$builder->build($width, 45);

\header('Expires: Thu, 21 Jul 1977 07:30:00 GMT');
\header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
\header('Cache-Control: post-check=0, pre-check=0', false);

\header('Content-Type: image/jpeg');
$builder->output();
