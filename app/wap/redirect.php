<?php

if (!\defined('PUN_ROOT')) {
    exit;
}

require PUN_ROOT.'include/functions.php';

$destination = $_GET['r'] ?? 'index.php';
if (
    !\is_string($destination)
    || '' === $destination
    || \str_starts_with($destination, '/')
    || \str_contains($destination, '\\')
    || \str_contains($destination, '..')
    || \preg_match('#[\x00-\x1F\x7F]|^[a-z][a-z0-9+.-]*:#i', $destination)
) {
    $destination = 'index.php';
}

\wap_redirect($destination);
