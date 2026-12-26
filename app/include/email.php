<?php

// Make sure no one attempts to run this script "directly"
if (!\defined('PUN')) {
    exit;
}

//
// Validate an e-mail address
//
function is_valid_email($email)
{
    if (\strlen($email) > 50) {
        return false;
    }

    return \preg_match('/^(([^<>()[\]\\.,;:\s@"\']+(\.[^<>()[\]\\.,;:\s@"\']+)*)|("[^"\']+"))@((\[\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}\])|(([a-zA-Z\d\-]+\.)+[a-zA-Z]{2,}))$/', $email);
}

/**
 * @param string $email
 *
 * @return bool
 */
function is_email_not_spammer($email)
{
    $context = \stream_context_create(['http' => ['timeout' => 3]]);
    $data = @\file_get_contents('http://api.stopforumspam.org/api?f=json&email='.\rawurlencode($email), false, $context);
    if (!$data) {
        return true;
    }
    $json = @\json_decode($data, true);
    if (!$json) {
        return true;
    }

    if (1 !== $json['success']) {
        return true;
    }
    if ($json['email']['appears'] > 0) {
        return false;
    }

    return true;
}

//
// Check if $email is banned
//
function is_banned_email($email, $pun_bans)
{
    foreach ($pun_bans as $cur_ban) {
        if ($cur_ban['email'] && ($email == $cur_ban['email'] || (!\str_contains($cur_ban['email'], '@') && false !== \stripos($email, '@'.$cur_ban['email'])))) {
            return true;
        }
    }

    return false;
}

/**
 * Send email.
 *
 * @param string $to
 * @param string $subject
 * @param string $message
 * @param string $reply
 *
 * @return bool
 */
function pun_mail($to, $subject, $message, $reply = '')
{
    global $pun_config, $lang_common;

    $sender = \str_replace('"', '', $pun_config['o_board_title'].' '.$lang_common['Mailer']);
    $from = '"=?UTF-8?B?'.\base64_encode($sender).'?=" <'.$pun_config['o_webmaster_email'].'>';

    // Default sender/return address
    if (!$reply) {
        $reply = $from;
    }

    // Do a little spring cleaning
    $to = \trim(\preg_replace('#[\n\r]+#s', '', $to));
    $subject = \trim(\preg_replace('#[\n\r]+#s', '', $subject));
    $from = \trim(\preg_replace('#[\n\r:]+#s', '', $from));
    $reply = \trim(\preg_replace('#[\n\r:]+#s', '', $reply));

    $subject = '=?UTF-8?B?'.\base64_encode($subject).'?=';
    $headers = 'From: '.$from."\r\n".
        'Reply-To: '.$reply."\r\n".
        'Date: '.\date('r')."\r\n".
        'MIME-Version: 1.0'."\r\n".
        'Content-transfer-encoding: 8bit'."\r\n".
        'Content-type: text/plain; charset=UTF-8'."\r\n".
        'X-Mailer: PunBB Mod v'.$pun_config['o_show_version'];

    // Make sure all linebreaks are CRLF in message (and strip out any NULL bytes)
    $message = \str_replace(["\n", "\0"], ["\r\n", ''], \pun_linebreaks($message));

    if ($pun_config['o_smtp_host']) {
        return \smtp_mail($to, $subject, $message, $headers);
    }
    // Change the linebreaks used in the headers according to OS
    if (0 === \stripos(\PHP_OS, 'MAC')) {
        $headers = \str_replace("\r\n", "\r", $headers);
    } elseif (0 !== \stripos(\PHP_OS, 'WIN')) {
        $headers = \str_replace("\r\n", "\n", $headers);
    }

    return \mail($to, $subject, $message, $headers);
}

/**
 * Parse SMTP address setting into connection target, hostname and port.
 *
 * @param string $address
 *
 * @return array{target: string, host: string, port: int}
 */
function smtp_parse_address($address): array
{
    $smtp = \parse_url((string) $address);
    if (!\is_array($smtp)) {
        return ['target' => '', 'host' => '', 'port' => 25];
    }

    $scheme = (string) ($smtp['scheme'] ?? '');
    $host = (string) ($smtp['host'] ?? '');
    if ('' === $host && '' === $scheme) {
        $host = (string) ($smtp['path'] ?? '');
    }

    return [
        'target' => ('' !== $scheme ? $scheme.'://' : '').$host,
        'host' => $host,
        'port' => (int) ($smtp['port'] ?? 25),
    ];
}

/**
 * @param resource $socket
 */
function smtp_expect($socket, string $expected_code, string $command = ''): string
{
    if ('' !== $command && false === \fwrite($socket, $command."\r\n")) {
        throw new RuntimeException('Could not send data to SMTP server.');
    }

    $response = '';
    do {
        $line = \fgets($socket, 512);
        $meta = \stream_get_meta_data($socket);
        if (false === $line || !empty($meta['timed_out']) || \strlen($line) < 4) {
            throw new RuntimeException('Could not get SMTP server response.');
        }
        $response .= $line;
    } while (' ' !== $line[3]);

    $response = \trim($response);
    if (!\str_starts_with($response, $expected_code)) {
        throw new RuntimeException('SMTP server returned unexpected response: "'.$response.'"');
    }

    return $response;
}

function smtp_supports_starttls(string $response): bool
{
    return 1 === \preg_match('/^250[- ]STARTTLS(?:\s|$)/mi', $response);
}

/**
 * @param resource $socket
 */
function smtp_hello($socket, string $hostname): void
{
    $server_name = (string) ($_SERVER['SERVER_NAME'] ?? '');
    if ('' === $server_name) {
        $server_name = 'localhost';
    }

    $response = \smtp_expect($socket, '250', 'EHLO '.$server_name);
    if (!\smtp_supports_starttls($response)) {
        return;
    }

    \smtp_expect($socket, '220', 'STARTTLS');

    \stream_context_set_option($socket, 'ssl', 'peer_name', \trim($hostname, '[]'));

    \error_clear_last();
    $result = @\stream_socket_enable_crypto($socket, true, \STREAM_CRYPTO_METHOD_TLS_CLIENT);
    if (true !== $result) {
        $last_error = \error_get_last();
        $message = 'Could not enable TLS encryption on SMTP connection.';
        if (!empty($last_error['message'])) {
            $message .= ' '.$last_error['message'];
        }

        throw new RuntimeException($message);
    }

    \smtp_expect($socket, '250', 'EHLO '.$server_name);
}

/**
 * Verify SMTP connection and authentication.
 *
 * @param string $host
 * @param string $user
 * @param string $pass
 *
 * @return array{success: bool, error: string}
 */
function smtp_check($host, $user, $pass): array
{
    $host = \trim((string) $host);
    if ('' === $host) {
        return ['success' => false, 'error' => 'SMTP host is empty.'];
    }

    $smtp = \smtp_parse_address($host);
    if ('' === $smtp['target'] || \str_ends_with($smtp['target'], '://') || $smtp['port'] < 1 || $smtp['port'] > 65535) {
        return ['success' => false, 'error' => 'Invalid SMTP host or port "'.$host.'".'];
    }

    $user = (string) $user;
    $pass = (string) $pass;
    if (('' === $user) !== ('' === $pass)) {
        return ['success' => false, 'error' => 'Both SMTP username and password must be specified.'];
    }

    $errno = 0;
    $errstr = '';
    $socket = @\fsockopen($smtp['target'], $smtp['port'], $errno, $errstr, 10);
    if (false === $socket) {
        return ['success' => false, 'error' => 'Could not connect to smtp host "'.$host.'" ('.$errno.') ('.$errstr.')'];
    }
    \stream_set_timeout($socket, 10);

    try {
        \smtp_expect($socket, '220');
        \smtp_hello($socket, $smtp['host']);

        if ('' !== $user) {
            \smtp_expect($socket, '334', 'AUTH LOGIN');
            \smtp_expect($socket, '334', \base64_encode($user));
            \smtp_expect($socket, '235', \base64_encode($pass));
        }
        @\fwrite($socket, 'QUIT'."\r\n");
    } catch (RuntimeException $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    } finally {
        \fclose($socket);
    }

    return ['success' => true, 'error' => ''];
}

/**
 * This function was originally a part of the phpBB Group forum software phpBB2 (http://www.phpbb.com).
 * They deserve all the credit for writing it. I made small modifications for it to suit PunBB and it's coding standards.
 *
 * @param string $to
 * @param string $subject
 * @param string $message
 * @param string $headers
 *
 * @return bool
 */
function smtp_mail($to, $subject, $message, $headers = '')
{
    global $pun_config;

    $recipients = \explode(',', $to);

    $smtp = \smtp_parse_address($pun_config['o_smtp_host']);

    if (!($socket = @\fsockopen($smtp['target'], $smtp['port'], $errno, $errstr, 15))) {
        \error_log('Could not connect to smtp host "'.$pun_config['o_smtp_host'].'" ('.$errno.') ('.$errstr.')');

        return false;
    }
    \stream_set_timeout($socket, 15);

    try {
        \smtp_expect($socket, '220');
        \smtp_hello($socket, $smtp['host']);

        if ($pun_config['o_smtp_user'] && $pun_config['o_smtp_pass']) {
            \smtp_expect($socket, '334', 'AUTH LOGIN');
            \smtp_expect($socket, '334', \base64_encode($pun_config['o_smtp_user']));
            \smtp_expect($socket, '235', \base64_encode($pun_config['o_smtp_pass']));
        }

        \smtp_expect($socket, '250', 'MAIL FROM: <'.$pun_config['o_webmaster_email'].'>');

        $to_header = 'To: ';
        @\reset($recipients);
        foreach ($recipients as $email) {
            \smtp_expect($socket, '250', 'RCPT TO: <'.$email.'>');
            $to_header .= '<'.$email.'>, ';
        }

        \smtp_expect($socket, '354', 'DATA');

        \fwrite($socket, 'Subject: '.$subject."\r\n".$to_header."\r\n".$headers."\r\n\r\n".$message."\r\n");
        \smtp_expect($socket, '250', '.');

        @\fwrite($socket, 'QUIT'."\r\n");
    } catch (RuntimeException $e) {
        @\fclose($socket);
        \error_log('Unable to send e-mail. Please contact the forum administrator with the following error message reported by the SMTP server: "'.$e->getMessage().'"');

        return false;
    }
    \fclose($socket);

    return true;
}
