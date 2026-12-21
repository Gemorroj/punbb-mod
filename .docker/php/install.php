<?php

\mysqli_report(\MYSQLI_REPORT_ERROR | \MYSQLI_REPORT_STRICT);

$host = \getenv('FORUM_DB_HOST') ?: 'localhost';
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

$db = new mysqli($host, $username, $password, $database);
$result = $db->query("SHOW TABLES LIKE 'config'");
if ($result->num_rows > 0) {
    $stmt = $db->prepare("UPDATE `config` SET `conf_value` = ? WHERE `conf_name` = 'o_base_url'");
    $stmt->bind_param('s', $baseUrl);
    $stmt->execute();
    $stmt->close();
    $db->close();

    \fwrite(\STDOUT, "Forum database already initialized; o_base_url = {$baseUrl}.\n");
    exit(0);
}
$db->close();

require \dirname(__DIR__, 2).'/bin/install.php';
