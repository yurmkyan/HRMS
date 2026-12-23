<?php
function send_mail(string $to, string $subject, string $htmlBody, string $textBody = ''): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $to . $subject)) {
        return false;
    }
    $textBody = $textBody !== '' ? $textBody : trim(html_entity_decode(strip_tags($htmlBody), ENT_QUOTES, 'UTF-8'));
    $boundary = 'b' . bin2hex(random_bytes(12));
    $fromName = '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?=';

    $headers = [
        'Date: ' . date('r'),
        'From: ' . $fromName . ' <' . MAIL_FROM . '>',
        'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . (parse_url(mail_domain_url(), PHP_URL_HOST) ?: 'hrms.local') . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($textBody))
        . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody))
        . "--$boundary--\r\n";

    if (SMTP_HOST !== '') {
        return smtp_send($to, $encodedSubject, $headers, $body);
    }

    return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
}

function mail_domain_url(): string {
    return APP_URL !== '' ? APP_URL : ('http://' . ($_SERVER['HTTP_HOST'] ?? 'hrms.local'));
}

function smtp_send(string $to, string $encodedSubject, array $headers, string $body): bool {
    $secure = strtolower(SMTP_SECURE);
    $remote = ($secure === 'ssl' ? 'ssl://' : '') . SMTP_HOST . ':' . SMTP_PORT;
    $socket = @stream_socket_client($remote, $errno, $errstr, 15);
    if (!$socket) {
        error_log("HRMS SMTP connect failed: $errstr ($errno)");
        return false;
    }
    stream_set_timeout($socket, 15);

    $read = function () use ($socket): string {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (string $line, array $okCodes) use ($socket, $read): bool {
        fwrite($socket, $line . "\r\n");
        $resp = $read();
        return in_array((int)substr($resp, 0, 3), $okCodes, true);
    };

    $ok = (int)substr($read(), 0, 3) === 220;
    $host = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $ok = $ok && $cmd('EHLO ' . $host, [250]);

    if ($ok && $secure === 'tls') {
        $ok = $cmd('STARTTLS', [220]) && stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $ok = $ok && $cmd('EHLO ' . $host, [250]);
    }
    if ($ok && SMTP_USER !== '') {
        $ok = $cmd('AUTH LOGIN', [334]) && $cmd(base64_encode(SMTP_USER), [334]) && $cmd(base64_encode(SMTP_PASS), [235]);
    }
    $ok = $ok && $cmd('MAIL FROM:<' . MAIL_FROM . '>', [250]) && $cmd('RCPT TO:<' . $to . '>', [250, 251]) && $cmd('DATA', [354]);
    if ($ok) {
        $message = implode("\r\n", $headers) . "\r\nTo: <$to>\r\nSubject: $encodedSubject\r\n\r\n" . $body;
        $message = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $message));
        $message = str_replace("\n", "\r\n", $message);
        $ok = $cmd($message . "\r\n.", [250]);
    }
    @fwrite($socket, "QUIT\r\n");
    fclose($socket);
    if (!$ok) {
        error_log('HRMS SMTP send failed');
    }
    return $ok;
}
