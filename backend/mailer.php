<?php
declare(strict_types=1);

/**
 * Sends an HTML email via configured SMTP (with TLS/SSL & AUTH LOGIN),
 * falls back to local email logging when SMTP is disabled or unavailable,
 * and always stores a full record in `email_logs`.
 */
function sendSystemEmail(
    PDO $pdo,
    string $toEmail,
    string $toName,
    string $subject,
    string $bodyHtml
): array {
    $settings = getAppSettings($pdo);
    $fromEmail = $settings['smtp_from_email'] ?: 'no-reply@trimex.edu.ph';
    $fromName = $settings['smtp_from_name'] ?: 'Trimex GSO Equipment Inventory';
    $smtpEnabled = ($settings['smtp_enabled'] ?? '0') === '1';
    $smtpHost = trim($settings['smtp_host'] ?? '');
    $smtpPort = (int)($settings['smtp_port'] ?? 587);
    $smtpEnc = strtolower(trim($settings['smtp_encryption'] ?? 'tls'));
    $smtpUser = trim($settings['smtp_username'] ?? '');
    $smtpPass = (string)($settings['smtp_password'] ?? '');

    $wrappedHtml = wrapEmailTemplate($subject, $toName, $bodyHtml);

    $deliveryMethod = 'logged_only';
    $status = 'logged';
    $errorMessage = null;

    if ($smtpEnabled && $smtpHost !== '') {
        $deliveryMethod = 'smtp';
        $result = smtpSend(
            $smtpHost,
            $smtpPort > 0 ? $smtpPort : 587,
            $smtpEnc,
            $smtpUser,
            $smtpPass,
            $fromEmail,
            $fromName,
            $toEmail,
            $toName,
            $subject,
            $wrappedHtml
        );
        if ($result['ok']) {
            $status = 'sent';
        } else {
            $status = 'failed';
            $errorMessage = $result['error'];
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO email_logs (recipient_email, recipient_name, subject, body_html, delivery_method, status, error_message)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$toEmail, $toName, $subject, $wrappedHtml, $deliveryMethod, $status, $errorMessage]);

    return [
        'id' => (int)$pdo->lastInsertId(),
        'delivery_method' => $deliveryMethod,
        'status' => $status,
        'error' => $errorMessage,
    ];
}

function wrapEmailTemplate(string $subject, string $recipientName, string $contentHtml): string
{
    $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($recipientName ?: 'Valued User', ENT_QUOTES, 'UTF-8');
    $year = date('Y');

    return <<<HTML
<!doctype html>
<html lang="en">
<head><meta charset="UTF-8" /><title>{$safeSubject}</title></head>
<body style="margin:0;padding:24px;background:#f4f7f6;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
  <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
    <div style="background:#cf0a0a;color:#ffffff;padding:20px 24px;">
      <h2 style="margin:0;font-size:18px;">Trimex Colleges Inc. — General Services Office</h2>
      <p style="margin:4px 0 0;font-size:13px;opacity:0.9;">Equipment Inventory &amp; Borrowing System</p>
    </div>
    <div style="padding:24px;line-height:1.6;font-size:14px;">
      <p style="margin-top:0;">Hello <strong>{$safeName}</strong>,</p>
      {$contentHtml}
      <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0 16px;" />
      <p style="font-size:12px;color:#64748b;margin:0;">
        This is an automated email notification from the GSO Equipment Inventory System.<br />
        &copy; {$year} Trimex Colleges Inc. General Services Office.
      </p>
    </div>
  </div>
</body>
</html>
HTML;
}

function smtpReadResponse($socket): array
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] === ' ') {
            break;
        }
    }
    $code = (int)substr($response, 0, 3);
    return ['code' => $code, 'raw' => trim($response)];
}

function smtpCommand($socket, string $command, array $expectedCodes): array
{
    fwrite($socket, $command . "\r\n");
    $res = smtpReadResponse($socket);
    if (!in_array($res['code'], $expectedCodes, true)) {
        return ['ok' => false, 'error' => "SMTP error on command: {$res['raw']}"];
    }
    return ['ok' => true, 'res' => $res];
}

function smtpSend(
    string $host,
    int $port,
    string $encryption,
    string $username,
    string $password,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody
): array {
    $transportHost = ($encryption === 'ssl') ? "ssl://{$host}" : $host;
    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client(
        "{$transportHost}:{$port}",
        $errno,
        $errstr,
        10,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        return ['ok' => false, 'error' => "Connection failed ({$errno}): {$errstr}"];
    }

    stream_set_timeout($socket, 10);

    try {
        $greeting = smtpReadResponse($socket);
        if ($greeting['code'] !== 220) {
            return ['ok' => false, 'error' => "Unexpected SMTP greeting: {$greeting['raw']}"];
        }

        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $ehlo = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
        if (!$ehlo['ok']) {
            return $ehlo;
        }

        if ($encryption === 'tls') {
            $starttls = smtpCommand($socket, 'STARTTLS', [220]);
            if (!$starttls['ok']) {
                return $starttls;
            }
            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) {
                return ['ok' => false, 'error' => 'Failed to negotiate TLS encryption with SMTP server.'];
            }
            $ehlo2 = smtpCommand($socket, "EHLO {$ehloHost}", [250]);
            if (!$ehlo2['ok']) {
                return $ehlo2;
            }
        }

        if ($username !== '') {
            $auth = smtpCommand($socket, 'AUTH LOGIN', [334]);
            if (!$auth['ok']) {
                return $auth;
            }
            $uRes = smtpCommand($socket, base64_encode($username), [334]);
            if (!$uRes['ok']) {
                return $uRes;
            }
            $pRes = smtpCommand($socket, base64_encode($password), [235]);
            if (!$pRes['ok']) {
                return $pRes;
            }
        }

        $mailFrom = smtpCommand($socket, "MAIL FROM:<{$fromEmail}>", [250]);
        if (!$mailFrom['ok']) {
            return $mailFrom;
        }
        $rcptTo = smtpCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
        if (!$rcptTo['ok']) {
            return $rcptTo;
        }
        $dataCmd = smtpCommand($socket, 'DATA', [354]);
        if (!$dataCmd['ok']) {
            return $dataCmd;
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeFromName = str_replace(["\r", "\n"], '', $fromName);
        $safeToName = str_replace(["\r", "\n"], '', $toName ?: $toEmail);

        $headers = [
            "Date: " . date('r'),
            "From: {$safeFromName} <{$fromEmail}>",
            "To: {$safeToName} <{$toEmail}>",
            "Subject: {$encodedSubject}",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];

        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody));
        fwrite($socket, $message . "\r\n.\r\n");

        $endRes = smtpReadResponse($socket);
        if ($endRes['code'] !== 250) {
            return ['ok' => false, 'error' => "SMTP data rejected: {$endRes['raw']}"];
        }

        fwrite($socket, "QUIT\r\n");
        return ['ok' => true, 'error' => null];
    } finally {
        fclose($socket);
    }
}
