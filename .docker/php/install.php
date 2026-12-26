<?php

$host = \getenv('FORUM_DB_HOST') ?: '127.0.0.1';
$username = \getenv('FORUM_DB_USER') ?: 'root';
$password = \getenv('FORUM_DB_PASSWORD') ?: '';
$database = \getenv('FORUM_DB_NAME') ?: 'forum';

$baseUrl = \getenv('FORUM_BASE_URL') ?: 'http://localhost:8080';
$parts = \parse_url($baseUrl);
if (!\is_array($parts) || empty($parts['host'])) {
    \fwrite(\STDERR, "Invalid FORUM_BASE_URL: {$baseUrl}\n");
    exit(1);
}

$scheme = $parts['scheme'] ?? 'http';
if (isset($parts['port']) && (('http' === $scheme && 80 === $parts['port']) || ('https' === $scheme && 443 === $parts['port']))) {
    unset($parts['port']);
}
$baseUrl = $scheme.'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '').($parts['path'] ?? '');

$port = null;
if (1 === \substr_count($host, ':')) {
    [$candidate_host, $candidate_port] = \explode(':', $host, 2);
    if (\ctype_digit($candidate_port)) {
        $host = $candidate_host;
        $port = $candidate_port;
    }
}
$dsn = 'mysql:host='.$host;
if (null !== $port) {
    $dsn .= ';port='.$port;
}
$dsn .= ';dbname='.$database.';charset=utf8mb4';

$db = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$result = $db->query("SHOW TABLES LIKE 'config'");
if (false !== $result->fetchColumn()) {
    $stmt = $db->prepare("UPDATE `config` SET `conf_value` = ? WHERE `conf_name` = 'o_base_url'");
    $stmt->execute([$baseUrl]);
    $db = null;

    \fwrite(\STDOUT, "Forum database already initialized; o_base_url = {$baseUrl}.\n");
    exit(0);
}
$db = null;

require \dirname(__DIR__, 2).'/bin/install.php';
