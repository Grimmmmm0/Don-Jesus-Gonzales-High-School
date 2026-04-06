<?php
require_once __DIR__ . '/config.php';

/* ============================================================
 *  sendParentNotification()
 *  Called after every successful RFID scan.
 * ============================================================ */
function sendParentNotification($student, $attendance) {
    $db = getDB();

    if (!getSetting('notifications_enabled')) return;

    $timeFormatted = date('h:i A', strtotime($attendance['time_in']));
    $statusText    = ucfirst($attendance['status']);
    $schoolName    = getSetting('school_name') ?: 'School';

    $emailEnabled = (bool) getSetting('email_enabled');
    $smsEnabled   = (bool) getSetting('sms_enabled');

    if ($emailEnabled && $smsEnabled)  $notifType = 'both';
    elseif ($emailEnabled)              $notifType = 'email';
    elseif ($smsEnabled)                $notifType = 'sms';
    else                                return;

    $plainMessage = "Dear Parent/Guardian, your child {$student['full_name']} has entered {$schoolName} at {$timeFormatted} ({$statusText}).";

    $stmt = $db->prepare("INSERT INTO notifications (student_id, attendance_id, type, message, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iiss", $student['id'], $attendance['id'], $notifType, $plainMessage);
    $stmt->execute();
    $notifId = $db->insert_id;

    $success = true;

    if ($emailEnabled && !empty($student['parent_email'])) {
        $subject  = "Attendance Alert — {$student['full_name']}";
        $htmlBody = buildEmailHtml($student, $schoolName, $timeFormatted, $statusText);
        $emailSent = sendEmail($student['parent_email'], $subject, $htmlBody, $plainMessage);
        if (!$emailSent) $success = false;
    }

    if ($smsEnabled && !empty($student['parent_phone'])) {
        if (!sendSMS($student['parent_phone'], $plainMessage)) $success = false;
    }

    $status = $success ? 'sent' : 'failed';
    $stmt2  = $db->prepare("UPDATE notifications SET status = ?, sent_at = NOW() WHERE id = ?");
    $stmt2->bind_param("si", $status, $notifId);
    $stmt2->execute();
}

/* ============================================================
 *  buildEmailHtml() — Pretty HTML email for parents
 * ============================================================ */
function buildEmailHtml($student, $schoolName, $timeFormatted, $statusText) {
    $name     = htmlspecialchars($student['full_name']);
    $school   = htmlspecialchars($schoolName);
    $statusLc = strtolower($statusText);

    $badgeColor = '#27ae60';
    if ($statusLc === 'late')      $badgeColor = '#e67e22';
    if ($statusLc === 'suspended') $badgeColor = '#e74c3c';

    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:30px 0;">
    <tr><td align="center">
      <table width="520" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
        <tr>
          <td style="background:#1a1a2e;padding:28px 32px;text-align:center;">
            <p style="margin:0;font-size:20px;font-weight:bold;color:#ffffff;letter-spacing:1px;">📋 {$school}</p>
            <p style="margin:6px 0 0;font-size:13px;color:#aab4c8;">RFID Attendance System</p>
          </td>
        </tr>
        <tr>
          <td style="padding:32px;">
            <p style="margin:0 0 16px;font-size:15px;color:#333;">Dear Parent / Guardian,</p>
            <p style="margin:0 0 24px;font-size:15px;color:#333;line-height:1.6;">
              Your child <strong>{$name}</strong> has been recorded at the school entrance.
            </p>
            <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8f9fb;border-radius:8px;border:1px solid #e2e8f0;">
              <tr><td style="padding:20px 24px;">
                <table width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td style="padding:8px 0;font-size:13px;color:#777;width:120px;">Student</td>
                    <td style="padding:8px 0;font-size:14px;color:#111;font-weight:bold;">{$name}</td>
                  </tr>
                  <tr>
                    <td style="padding:8px 0;font-size:13px;color:#777;">Time In</td>
                    <td style="padding:8px 0;font-size:14px;color:#111;font-weight:bold;">{$timeFormatted}</td>
                  </tr>
                  <tr>
                    <td style="padding:8px 0;font-size:13px;color:#777;">Status</td>
                    <td style="padding:8px 0;">
                      <span style="background:{$badgeColor};color:#fff;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:bold;">{$statusText}</span>
                    </td>
                  </tr>
                </table>
              </td></tr>
            </table>
            <p style="margin:24px 0 0;font-size:13px;color:#888;line-height:1.6;">
              This is an automated message. Please do not reply to this email.
            </p>
          </td>
        </tr>
        <tr>
          <td style="background:#f0f2f5;padding:16px 32px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#aaa;">&copy; {$school} — Attendance Notification</p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;
}

/* ============================================================
 *  sendEmail() — tries PHPMailer, then raw SMTP, then mail()
 * ============================================================ */
function sendEmail($to, $subject, $htmlBody, $plainText = '') {
    $smtpHost = getSetting('smtp_host');
    $smtpPort = (int)(getSetting('smtp_port') ?: 587);
    $smtpUser = getSetting('smtp_user');
    $smtpPass = getSetting('smtp_pass');
    $smtpFrom = getSetting('smtp_from') ?: $smtpUser;
    $fromName = getSetting('smtp_from_name') ?: 'RFID Attendance';

    // Try PHPMailer if installed
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtpPort;
            $mail->setFrom($smtpFrom, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $plainText;
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("PHPMailer: " . $e->getMessage());
            return false;
        }
    }

    // Raw SMTP fallback
    if (!empty($smtpHost) && !empty($smtpUser)) {
        return sendSMTPEmail($smtpHost, $smtpPort, $smtpUser, $smtpPass, $smtpFrom, $fromName, $to, $subject, $htmlBody, $plainText);
    }

    // PHP mail() last resort
    $headers  = "From: {$fromName} <{$smtpFrom}>\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    return mail($to, $subject, $htmlBody, $headers);
}

/* ============================================================
 *  sendSMTPEmail() — supports port 465 (SSL) and 587 (STARTTLS)
 * ============================================================ */
function sendSMTPEmail($host, $port, $user, $pass, $from, $fromName, $to, $subject, $htmlBody, $plainText = '') {
    $errno = 0; $errstr = '';

    // Port 465 = SSL wrapper, port 587 = plain then STARTTLS
    if ($port == 465) {
        $socket = @fsockopen("ssl://{$host}", $port, $errno, $errstr, 15);
    } else {
        $socket = @fsockopen($host, $port, $errno, $errstr, 15);
    }
    if (!$socket) { error_log("SMTP connect: $errstr ($errno)"); return false; }

    stream_set_timeout($socket, 15);

    $read = function() use ($socket) {
        $data = '';
        while ($line = fgets($socket, 1024)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };

    $cmd = function($c) use ($socket, $read) {
        fputs($socket, $c . "\r\n");
        return $read();
    };

    try {
        $read(); // banner
        $r = $cmd("EHLO localhost");
        if (!str_starts_with(trim($r), '2')) throw new Exception("EHLO: $r");

        // STARTTLS only for non-SSL ports
        if ($port != 465) {
            $r = $cmd("STARTTLS");
            if (!str_starts_with(trim($r), '220')) throw new Exception("STARTTLS: $r");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT))
                throw new Exception("TLS failed");
            $cmd("EHLO localhost");
        }

        $r = $cmd("AUTH LOGIN");
        if (!str_starts_with(trim($r), '334')) throw new Exception("AUTH: $r");

        $r = $cmd(base64_encode($user));
        if (!str_starts_with(trim($r), '334')) throw new Exception("User: $r");

        $r = $cmd(base64_encode($pass));
        if (!str_starts_with(trim($r), '235')) throw new Exception("Pass: $r");

        $r = $cmd("MAIL FROM: <{$from}>");
        if (!str_starts_with(trim($r), '250')) throw new Exception("MAIL FROM: $r");

        $r = $cmd("RCPT TO: <{$to}>");
        if (!str_starts_with(trim($r), '25')) throw new Exception("RCPT TO: $r");

        $r = $cmd("DATA");
        if (!str_starts_with(trim($r), '354')) throw new Exception("DATA: $r");

        $boundary = '=_' . md5(uniqid());
        $eFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $eSubject = '=?UTF-8?B?' . base64_encode($subject)  . '?=';

        $msg  = "From: {$eFrom} <{$from}>\r\n";
        $msg .= "To: {$to}\r\n";
        $msg .= "Subject: {$eSubject}\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n";

        $msg .= "--{$boundary}\r\n";
        $msg .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($plainText ?: strip_tags($htmlBody))) . "\r\n";

        $msg .= "--{$boundary}\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($htmlBody)) . "\r\n";

        $msg .= "--{$boundary}--\r\n.\r\n";

        fputs($socket, $msg);
        $r = $read();
        if (!str_starts_with(trim($r), '250')) throw new Exception("Rejected: $r");

        $cmd("QUIT");
        fclose($socket);
        return true;

    } catch (Exception $e) {
        error_log("SMTP: " . $e->getMessage());
        @fclose($socket);
        return false;
    }
}

/* ============================================================
 *  sendSMS() — Twilio
 * ============================================================ */
function sendSMS($phone, $message) {
    $sid   = getSetting('twilio_sid');
    $token = getSetting('twilio_token');
    $from  = getSetting('twilio_from');
    if (empty($sid) || empty($token) || empty($from)) return false;

    $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query(['To' => $phone, 'From' => $from, 'Body' => $message]),
        CURLOPT_USERPWD        => "{$sid}:{$token}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code === 201;
}

/* ============================================================
 *  sendTestEmail() — returns ['ok'=>bool, 'error'=>string]
 * ============================================================ */
function sendTestEmail($toEmail) {
    $schoolName = getSetting('school_name') ?: 'School';
    $html = buildEmailHtml(
        ['full_name' => 'Test Student'],
        $schoolName, date('h:i A'), 'Present'
    );
    return sendEmailDebug($toEmail, "✅ Test Email — {$schoolName} RFID System", $html,
        "This is a test email from your RFID Attendance System.");
}

/* ============================================================
 *  sendEmailDebug() — like sendEmail but returns detail
 * ============================================================ */
function sendEmailDebug($to, $subject, $htmlBody, $plainText = '') {
    $smtpHost = getSetting('smtp_host');
    $smtpPort = (int)(getSetting('smtp_port') ?: 587);
    $smtpUser = getSetting('smtp_user');
    $smtpPass = getSetting('smtp_pass');
    $smtpFrom = getSetting('smtp_from') ?: $smtpUser;
    $fromName = getSetting('smtp_from_name') ?: 'RFID Attendance';

    if (empty($smtpHost)) return ['ok' => false, 'error' => 'SMTP Host is empty. Please fill in your SMTP settings and save first.'];
    if (empty($smtpUser)) return ['ok' => false, 'error' => 'SMTP Username is empty.'];
    if (empty($smtpPass)) return ['ok' => false, 'error' => 'SMTP Password is empty.'];
    if (empty($smtpFrom)) return ['ok' => false, 'error' => 'From Email is empty.'];

    // Try PHPMailer if installed
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoload)) {
        require_once $autoload;
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $smtpHost;
            $mail->SMTPAuth   = true;
            $mail->Username   = $smtpUser;
            $mail->Password   = $smtpPass;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = $smtpPort;
            $mail->setFrom($smtpFrom, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $plainText;
            $mail->send();
            return ['ok' => true, 'error' => ''];
        } catch (Exception $e) {
            return ['ok' => false, 'error' => 'PHPMailer: ' . $e->getMessage()];
        }
    }

    // Raw SMTP with detailed error
    return sendSMTPEmailDebug($smtpHost, $smtpPort, $smtpUser, $smtpPass, $smtpFrom, $fromName, $to, $subject, $htmlBody, $plainText);
}

function sendSMTPEmailDebug($host, $port, $user, $pass, $from, $fromName, $to, $subject, $htmlBody, $plainText = '') {
    $errno = 0; $errstr = '';

    if ($port == 465) {
        $socket = @fsockopen("ssl://{$host}", $port, $errno, $errstr, 15);
    } else {
        $socket = @fsockopen($host, $port, $errno, $errstr, 15);
    }
    if (!$socket) return ['ok' => false, 'error' => "Cannot connect to {$host}:{$port} — {$errstr} (error {$errno}). Check your SMTP host/port or firewall."];

    stream_set_timeout($socket, 15);

    $read = function() use ($socket) {
        $data = '';
        while ($line = fgets($socket, 1024)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return trim($data);
    };

    $cmd = function($c) use ($socket, $read) {
        fputs($socket, $c . "\r\n");
        return $read();
    };

    try {
        $read(); // banner
        $r = $cmd("EHLO localhost");
        if (!str_starts_with($r, '2')) throw new Exception("EHLO rejected: $r");

        if ($port != 465) {
            $r = $cmd("STARTTLS");
            if (!str_starts_with($r, '220')) throw new Exception("STARTTLS rejected (try port 465 instead): $r");
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT))
                throw new Exception("TLS handshake failed. Your PHP may lack OpenSSL, or the certificate is invalid.");
            $cmd("EHLO localhost");
        }

        $r = $cmd("AUTH LOGIN");
        if (!str_starts_with($r, '334')) throw new Exception("AUTH LOGIN rejected: $r");

        $r = $cmd(base64_encode($user));
        if (!str_starts_with($r, '334')) throw new Exception("Username rejected: $r");

        $r = $cmd(base64_encode($pass));
        if (!str_starts_with($r, '235')) throw new Exception("Wrong password or App Password needed. Server said: $r");

        $r = $cmd("MAIL FROM: <{$from}>");
        if (!str_starts_with($r, '250')) throw new Exception("MAIL FROM rejected: $r");

        $r = $cmd("RCPT TO: <{$to}>");
        if (!str_starts_with($r, '25')) throw new Exception("Recipient rejected: $r");

        $r = $cmd("DATA");
        if (!str_starts_with($r, '354')) throw new Exception("DATA rejected: $r");

        $boundary = '=_' . md5(uniqid());
        $eFrom    = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $eSubject = '=?UTF-8?B?' . base64_encode($subject)  . '?=';

        $msg  = "From: {$eFrom} <{$from}>\r\nTo: {$to}\r\nSubject: {$eSubject}\r\n";
        $msg .= "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n\r\n";
        $msg .= "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($plainText ?: strip_tags($htmlBody))) . "\r\n";
        $msg .= "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($htmlBody)) . "\r\n";
        $msg .= "--{$boundary}--\r\n.\r\n";

        fputs($socket, $msg);
        $r = $read();
        if (!str_starts_with($r, '250')) throw new Exception("Message rejected after DATA: $r");

        $cmd("QUIT");
        fclose($socket);
        return ['ok' => true, 'error' => ''];

    } catch (Exception $e) {
        @fclose($socket);
        return ['ok' => false, 'error' => $e->getMessage()];
    }
}
