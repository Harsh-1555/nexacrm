<?php
// ============================================================
//  config/Mailer.php (FIXED - Composer Compatible)
// ============================================================

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

// ---- SHARED FALLBACK SMTP (configure once for system) ----
define('SMTP_HOST',     'smtp.gmail.com');
define('SMTP_PORT',     587);
define('SMTP_USER',     'your@gmail.com');
define('SMTP_PASS',     'your_app_password');
define('MAIL_FROM',     'your@gmail.com');
define('MAIL_FROM_NAME','NEXACRM');
// -----------------------------------------------------------

// Encryption key — change this in production (32+ chars)
define('SMTP_ENC_KEY', 'nexacrm_smtp_enc_key_change_me_32x');

// ── Encrypt / Decrypt helpers ─────────────────────────────
function smtpEncrypt(string $plaintext): string {
    $key  = substr(hash('sha256', SMTP_ENC_KEY, true), 0, 32);
    $iv   = random_bytes(16);
    $enc  = openssl_encrypt($plaintext, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $enc);
}

function smtpDecrypt(string $ciphertext): string {
    $key  = substr(hash('sha256', SMTP_ENC_KEY, true), 0, 32);
    $data = base64_decode($ciphertext);
    if (!$data || strlen($data) < 17) return '';
    $iv   = substr($data, 0, 16);
    $enc  = substr($data, 16);
    return openssl_decrypt($enc, 'AES-256-CBC', $key, 0, $iv) ?: '';
}
// ──────────────────────────────────────────────────────────


/**
 * getMailer() — Shared fallback SMTP
 */
function getMailer(): PHPMailer {

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->Port       = SMTP_PORT;
    $mail->CharSet    = 'UTF-8';

    // Modern secure method
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);

    return $mail;
}


/**
 * getUserMailer($db) — Per-user SMTP
 *
 * Returns:
 * ['mailer' => PHPMailer, 'mode' => 'personal'|'shared']
 */
function getUserMailer($db): array {

    $uid = (int)($_SESSION['userid'] ?? 0);

    if (!$uid) {
        return ['mailer' => getMailer(), 'mode' => 'shared'];
    }

    $res = $db->query("
        SELECT name, email, smtp_host, smtp_port,
               smtp_user, smtp_pass_enc
        FROM crm_users
        WHERE id = $uid
        LIMIT 1
    ");

    if (!$res || $res->num_rows === 0) {
        return ['mailer' => getMailer(), 'mode' => 'shared'];
    }

    $row = $res->fetch_assoc();

    // If user has not configured SMTP → fallback
    if (
        empty($row['smtp_host']) ||
        empty($row['smtp_user']) ||
        empty($row['smtp_pass_enc'])
    ) {
        return ['mailer' => getMailer(), 'mode' => 'shared'];
    }

    $pass = smtpDecrypt($row['smtp_pass_enc']);

    if (empty($pass)) {
        return ['mailer' => getMailer(), 'mode' => 'shared'];
    }

    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = $row['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $row['smtp_user'];
    $mail->Password   = $pass;
    $mail->Port       = (int)($row['smtp_port'] ?: 587);
    $mail->CharSet    = 'UTF-8';

    // Secure mode (default TLS)
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    // From = user's own account
    $mail->setFrom($row['smtp_user'], $row['name'] ?: $row['smtp_user']);

    return ['mailer' => $mail, 'mode' => 'personal'];
}


/**
 * hasUserSmtp($db)
 */
function hasUserSmtp($db): bool {

    $uid = (int)($_SESSION['userid'] ?? 0);

    if (!$uid) return false;

    $res = $db->query("
        SELECT id FROM crm_users
        WHERE id = $uid
        AND smtp_host IS NOT NULL
        AND smtp_host != ''
        LIMIT 1
    ");

    return $res && $res->num_rows > 0;
}