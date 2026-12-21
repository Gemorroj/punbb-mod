<?php

require \dirname(__DIR__).'/app/bootstrap.php';

$routes = [
    '/' => 'index.php',
    '/index.php' => 'index.php',
    '/wap/' => 'wap/index.php',
    '/wap/index.php' => 'wap/index.php',
    '/admin_bans.php' => 'admin_bans.php',
    '/admin_categories.php' => 'admin_categories.php',
    '/admin_files.php' => 'admin_files.php',
    '/admin_forums.php' => 'admin_forums.php',
    '/admin_groups.php' => 'admin_groups.php',
    '/admin_index.php' => 'admin_index.php',
    '/admin_loader.php' => 'admin_loader.php',
    '/admin_maintenance.php' => 'admin_maintenance.php',
    '/admin_options.php' => 'admin_options.php',
    '/admin_permissions.php' => 'admin_permissions.php',
    '/admin_prune.php' => 'admin_prune.php',
    '/admin_ranks.php' => 'admin_ranks.php',
    '/admin_reports.php' => 'admin_reports.php',
    '/admin_users.php' => 'admin_users.php',
    '/ajax.server.php' => 'ajax.server.php',
    '/captcha.php' => 'captcha.php',
    '/delete.php' => 'delete.php',
    '/download.php' => 'download.php',
    '/edit.php' => 'edit.php',
    '/filemap.php' => 'filemap.php',
    '/help.php' => 'help.php',
    '/karma.php' => 'karma.php',
    '/login.php' => 'login.php',
    '/map.php' => 'map.php',
    '/message_delete.php' => 'message_delete.php',
    '/message_list.php' => 'message_list.php',
    '/message_popup.php' => 'message_popup.php',
    '/message_send.php' => 'message_send.php',
    '/misc.php' => 'misc.php',
    '/moderate.php' => 'moderate.php',
    '/post.php' => 'post.php',
    '/profile.php' => 'profile.php',
    '/registration.php' => 'registration.php',
    '/search.php' => 'search.php',
    '/uploads.php' => 'uploads.php',
    '/userlist.php' => 'userlist.php',
    '/viewforum.php' => 'viewforum.php',
    '/viewprintable.php' => 'viewprintable.php',
    '/viewtopic.php' => 'viewtopic.php',
    '/wap/delete.php' => 'wap/delete.php',
    '/wap/edit.php' => 'wap/edit.php',
    '/wap/filemap.php' => 'wap/filemap.php',
    '/wap/help.php' => 'wap/help.php',
    '/wap/hide.php' => 'wap/hide.php',
    '/wap/karma.php' => 'wap/karma.php',
    '/wap/login.php' => 'wap/login.php',
    '/wap/message_delete.php' => 'wap/message_delete.php',
    '/wap/message_list.php' => 'wap/message_list.php',
    '/wap/message_send.php' => 'wap/message_send.php',
    '/wap/misc.php' => 'wap/misc.php',
    '/wap/moderate.php' => 'wap/moderate.php',
    '/wap/post.php' => 'wap/post.php',
    '/wap/profile.php' => 'wap/profile.php',
    '/wap/redirect.php' => 'wap/redirect.php',
    '/wap/registration.php' => 'wap/registration.php',
    '/wap/search.php' => 'wap/search.php',
    '/wap/uploads.php' => 'wap/uploads.php',
    '/wap/userlist.php' => 'wap/userlist.php',
    '/wap/viewforum.php' => 'wap/viewforum.php',
    '/wap/viewprintable.php' => 'wap/viewprintable.php',
    '/wap/viewtopic.php' => 'wap/viewtopic.php',
];

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = \parse_url($requestUri, \PHP_URL_PATH);
if (false === $requestPath) {
    \http_response_code(400);
    \header('Content-Type: text/html; charset=UTF-8');
    echo '400 Bad Request';
    exit;
}
if (null === $requestPath || '' === $requestPath) {
    $requestPath = '/';
}

if ('/wap' === $requestPath) {
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    \header('Location: /wap/'.('' !== $queryString ? '?'.$queryString : ''), true, 301);
    exit;
}

if (!isset($routes[$requestPath])) {
    \http_response_code(404);
    \header('Content-Type: text/html; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

$target = $routes[$requestPath];
$targetFile = PUN_ROOT.$target;
if (!\is_file($targetFile)) {
    \http_response_code(404);
    \header('Content-Type: text/html; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

$canonicalPath = '/'.$target;
\define('PUN_CURRENT_PATH', $canonicalPath);
\define('PUN_CURRENT_SCRIPT', \basename($target));
\define('PUN_WAP', \str_starts_with($target, 'wap/'));

$_SERVER['SCRIPT_NAME'] = $canonicalPath;
$_SERVER['PHP_SELF'] = $canonicalPath;
$_SERVER['SCRIPT_FILENAME'] = $targetFile;

unset($routes, $requestPath, $requestUri, $target, $targetFile, $canonicalPath, $queryString);

require $_SERVER['SCRIPT_FILENAME'];
