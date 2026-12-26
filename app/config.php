<?php

// Настройки
// $_SERVER['REMOTE_ADDR'] = (isset($_SERVER['HTTP_X_REAL_IP']) && preg_match('/^([1-9]|[1-9][0-9]|1[0-9][0-9]|2[0-4][0-9]|25[0-5])(\.([0-9]|[1-9][0-9]|1[0-9][0-9]|2[0-4][0-9]|25[0-5])){3}$/', $_SERVER['HTTP_X_REAL_IP'])) ? $_SERVER['HTTP_X_REAL_IP'] : $_SERVER['REMOTE_ADDR']; // nginx/angie

$db_host = \getenv('FORUM_DB_HOST') ?: '127.0.0.1'; // Хост
$db_name = \getenv('FORUM_DB_NAME') ?: 'forum';     // Имя БД
$db_username = \getenv('FORUM_DB_USER') ?: 'root';  // Имя пользователя БД
$db_password = \getenv('FORUM_DB_PASSWORD') ?: '';  // Пароль пользователя БД
$db_prefix = null;

// Это можете не трогать
$cookie_name = 'punbb_cookie';
$cookie_domain = '';
$cookie_path = '/';
$cookie_secure = \filter_var(\getenv('FORUM_COOKIE_SECURE') ?: '0', \FILTER_VALIDATE_BOOLEAN);
$cookie_seed = \getenv('FORUM_COOKIE_SEED') ?: 'change me';

\define('PUN', 1);
