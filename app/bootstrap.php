<?php

if (!\defined('PUN_ROOT')) {
    \define('PUN_ROOT', __DIR__.'/');
}

if (!\defined('PUN_PROJECT_ROOT')) {
    \define('PUN_PROJECT_ROOT', \dirname(__DIR__).'/');
}

if (!\defined('PUN_PUBLIC_ROOT')) {
    \define('PUN_PUBLIC_ROOT', PUN_PROJECT_ROOT.'public/');
}
