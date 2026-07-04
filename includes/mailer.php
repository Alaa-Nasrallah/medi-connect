<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

env_load(dirname(__DIR__) . '/.env');

function mailer_is_enabled(): bool
{
    return (bool) env('MAIL_ENABLED', false);
}

function mailer_from(): string
{
    return (string) env('MAIL_FROM', 'Medi-Connect <noreply@localhost>');
}

/**
 * Send email via SMTP when configured, otherwise log in dev.
 */
function mailer_send(string $to, string $subject, string $htmlBody, string $textBody = ''): bool
{
    if ($textBody === '') {
        $textBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));
    }

    if (!mailer_is_enabled()) {
        error_log("[Medi-Connect mail] To: {$to}\nSubject: {$subject}\n{$textBody}");
        return true;
    }

    $host = (string) env('MAIL_HOST', '');
    $port = (int) env('MAIL_PORT', 587);
    $username = (string) env('MAIL_USERNAME', '');
    $password = (string) env('MAIL_PASSWORD', '');
    $encryption = strtolower((string) env('MAIL_ENCRYPTION', 'tls'));

    if ($host === '' || $username === '' || $password === '') {
        error_log('[Medi-Connect mail] SMTP not configured.');
        return false;
    }

    $errno = 0;
    $errstr = '';
    $transport = $encryption === 'ssl' ? "ssl://{$host}" : $host;
    $socket = @fsockopen($transport, $port, $errno, $errstr, 15);
    if (!$socket) {
        error_log("[Medi-Connect mail] Connection failed: {$errstr}");
        return false;
    }

    $read = static function () use ($socket): string {
        $data = '';
        while ($line = fgets($socket, 515)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };

    $write = static function (string $cmd) use ($socket): void {
        fwrite($socket, $cmd . "\r\n");
    };

    $read();
    $write('EHLO localhost');
    $read();

    if ($encryption === 'tls') {
        $write('STARTTLS');
        $read();
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $write('EHLO localhost');
        $read();
    }

    $write('AUTH LOGIN');
    $read();
    $write(base64_encode($username));
    $read();
    $write(base64_encode($password));
    $auth = $read();
    if (!str_starts_with($auth, '235')) {
        fclose($socket);
        error_log('[Medi-Connect mail] SMTP auth failed.');
        return false;
    }

    $from = mailer_from();
    preg_match('/<([^>]+)>/', $from, $matches);
    $fromEmail = $matches[1] ?? trim($from);

    $write("MAIL FROM:<{$fromEmail}>");
    $read();
    $write("RCPT TO:<{$to}>");
    $read();
    $write('DATA');
    $read();

    $headers = [
        "From: {$from}",
        "To: {$to}",
        "Subject: {$subject}",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
    ];

    $message = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
    $write($message);
    $result = $read();
    $write('QUIT');
    fclose($socket);

    return str_starts_with($result, '250');
}

function mailer_password_reset(string $to, string $resetUrl): bool
{
    $subject = 'Reset your Medi-Connect password';
    $html = '<p>You requested a password reset.</p>'
        . '<p><a href="' . htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') . '">Reset password</a></p>'
        . '<p>This link expires in 1 hour.</p>';
    return mailer_send($to, $subject, $html);
}

function mailer_verification(string $to, string $verifyUrl): bool
{
    $subject = 'Verify your Medi-Connect account';
    $html = '<p>Welcome to Medi-Connect.</p>'
        . '<p><a href="' . htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8') . '">Verify email</a></p>';
    return mailer_send($to, $subject, $html);
}
