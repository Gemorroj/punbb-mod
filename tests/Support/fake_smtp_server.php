<?php

$port = (int) ($argv[1] ?? 0);
$mode = $argv[2] ?? 'ok';
$readyFile = (string) ($argv[3] ?? '');

$server = \stream_socket_server('tcp://127.0.0.1:'.$port, $errno, $errstr);
if (false === $server) {
    \fwrite(\STDERR, $errno.': '.$errstr."\n");
    exit(1);
}

if ('' !== $readyFile) {
    \file_put_contents($readyFile, '1');
}

$conn = @\stream_socket_accept($server, 5);
if (false === $conn) {
    @\unlink($readyFile);
    exit(2);
}
\stream_set_timeout($conn, 5);

\fwrite($conn, "220 fake.local ESMTP\r\n");
$auth_step = 0;
$in_data = false;
while (false !== ($line = \fgets($conn, 512))) {
    if ($in_data) {
        if ('.' === \rtrim($line, "\r\n")) {
            $in_data = false;
            \fwrite($conn, "250 OK\r\n");
        }

        continue;
    }

    $command = \trim($line);
    if (\str_starts_with($command, 'EHLO ') || \str_starts_with($command, 'HELO ')) {
        if ('starttls_fail' === $mode) {
            \fwrite($conn, "250-fake.local\r\n250-STARTTLS\r\n250 AUTH LOGIN\r\n");
        } else {
            \fwrite($conn, "250-fake.local\r\n250 AUTH LOGIN\r\n");
        }
    } elseif ('STARTTLS' === $command) {
        \fwrite($conn, "454 TLS not available\r\n");
        break;
    } elseif ('AUTH LOGIN' === $command) {
        $auth_step = 1;
        \fwrite($conn, "334 VXNlcm5hbWU6\r\n");
    } elseif (1 === $auth_step) {
        $auth_step = 2;
        \fwrite($conn, "334 UGFzc3dvcmQ6\r\n");
    } elseif (2 === $auth_step) {
        $auth_step = 3;
        if ('bad_auth' === $mode) {
            \fwrite($conn, "535 Authentication failed\r\n");
        } else {
            \fwrite($conn, "235 Authentication successful\r\n");
        }
    } elseif (\str_starts_with($command, 'MAIL FROM:')) {
        \fwrite($conn, "250 OK\r\n");
    } elseif (\str_starts_with($command, 'RCPT TO:')) {
        if ('limit' === $mode) {
            \fwrite($conn, "550 Limit per day 501/500\r\n");
        } else {
            \fwrite($conn, "250 OK\r\n");
        }
    } elseif ('DATA' === $command) {
        $in_data = true;
        \fwrite($conn, "354 End data with <CR><LF>.<CR><LF>\r\n");
    } elseif ('QUIT' === $command) {
        @\fwrite($conn, "221 Bye\r\n");
        break;
    } else {
        \fwrite($conn, "500 Unknown command\r\n");
    }
}
\fclose($conn);
\fclose($server);
@\unlink($readyFile);
