<?php
// ============================================================
//  email_settings.php  —  Per-user SMTP configuration
//  Every user (manager or sales) sets up their own email here.
//  Credentials are AES-256 encrypted before storing in DB.
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'config/Mailer.php';
require_once 'class/User.php';

$database = new Database();
$db       = $database->getConnection();
$user     = new User($db);

if (!$user->loggedIn()) { header('Location: home.php'); exit; }

$uid = (int)$_SESSION['userid'];

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$msg     = '';
$msgType = 'success';

// ── Load current settings ────────────────────────────────────────────
$res     = $db->query("SELECT * FROM crm_users WHERE id=$uid LIMIT 1");
$me      = $res->fetch_assoc();
$hasSMTP = !empty($me['smtp_host']) && !empty($me['smtp_user']) && !empty($me['smtp_pass_enc']);

// ── Handle POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- Save settings ----
    if ($action === 'save') {
        $host   = trim($_POST['smtp_host']   ?? '');
        $port   = (int)($_POST['smtp_port']  ?? 587);
        $secure = $_POST['smtp_secure']      ?? 'tls';
        $suser  = trim($_POST['smtp_user']   ?? '');
        $spass  = trim($_POST['smtp_pass']   ?? '');

        if (!in_array($secure, ['tls','ssl'])) $secure = 'tls';
        if ($port < 1 || $port > 65535) $port = 587;

        if (!$host || !$suser) {
            $msg = 'SMTP Host and Username are required.';
            $msgType = 'error';
        } else {
            // Only re-encrypt password if a new one was entered
            if ($spass !== '') {
                $encPass = smtpEncrypt($spass);
                $stmt = $db->prepare(
                    "UPDATE crm_users
                     SET smtp_host=?, smtp_port=?, smtp_secure=?, smtp_user=?, smtp_pass_enc=?
                     WHERE id=?"
                );
                $stmt->bind_param('sisssi', $host, $port, $secure, $suser, $encPass, $uid);
            } else {
                // Keep existing password unchanged
                $stmt = $db->prepare(
                    "UPDATE crm_users
                     SET smtp_host=?, smtp_port=?, smtp_secure=?, smtp_user=?
                     WHERE id=?"
                );
                $stmt->bind_param('sissi', $host, $port, $secure, $suser, $uid);
            }
            $stmt->execute();
            $msg = 'Email settings saved successfully!';
            // Reload
            $res  = $db->query("SELECT * FROM crm_users WHERE id=$uid LIMIT 1");
            $me   = $res->fetch_assoc();
            $hasSMTP = !empty($me['smtp_host']) && !empty($me['smtp_user']) && !empty($me['smtp_pass_enc']);
            header("Location: email_settings.php?msg=" . urlencode($msg)); exit;
        }
    }

    // ---- Clear / disconnect ----
    if ($action === 'clear') {
        $db->query(
            "UPDATE crm_users
             SET smtp_host=NULL, smtp_port=NULL, smtp_secure=NULL,
                 smtp_user=NULL, smtp_pass_enc=NULL
             WHERE id=$uid"
        );
        header("Location: email_settings.php?msg=" . urlencode('Email settings removed. Using shared account.') . "&type=info");
        exit;
    }

    // ---- Test send ----
    if ($action === 'test') {
        $testTo = trim($_POST['test_to'] ?? '');
        if (!$testTo || !filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Enter a valid email address to send the test to.';
            $msgType = 'error';
        } else {
            try {
                $result = getUserMailer($db);
                $mail   = $result['mailer'];
                $mode   = $result['mode'];

                if ($mode === 'shared') {
                    throw new Exception('Your personal SMTP is not configured yet. Save your settings first.');
                }

                $mail->addAddress($testTo);
                $mail->Subject = 'NEXACRM — SMTP Test Email';
                $mail->isHTML(true);
                $mail->Body = '
                    <div style="font-family:Inter,sans-serif;max-width:480px;margin:0 auto;padding:32px;background:#f9f9f9;border-radius:12px">
                        <h2 style="color:#7c3aed;margin-bottom:8px">&#9989; SMTP Test Successful</h2>
                        <p style="color:#333;line-height:1.7">
                            This test email was sent from <strong>' . h($me['name']) . '</strong>
                            using their personal SMTP account configured in NEXACRM.
                        </p>
                        <p style="color:#666;font-size:.85rem">
                            Sent by: ' . h($me['smtp_user']) . '<br>
                            Via: ' . h($me['smtp_host']) . ':' . (int)$me['smtp_port'] . '
                        </p>
                        <hr style="border:none;border-top:1px solid #e5e5e5;margin:20px 0">
                        <p style="color:#999;font-size:.78rem">NEXACRM &mdash; Per-User Email System</p>
                    </div>';
                $mail->AltBody = 'SMTP Test from NEXACRM — sent by ' . $me['smtp_user'];
                $mail->send();

                $msg     = "Test email sent successfully to {$testTo}! Check your inbox.";
                $msgType = 'success';
            } catch (\PHPMailer\PHPMailer\Exception $e) {
                $msg     = 'SMTP Error: ' . $e->getMessage();
                $msgType = 'error';
            } catch (\Exception $e) {
                $msg     = 'Error: ' . $e->getMessage();
                $msgType = 'error';
            }
        }
    }
}

if (!$msg && isset($_GET['msg'])) {
    $msg     = $_GET['msg'];
    $msgType = $_GET['type'] ?? 'success';
}

$pageTitle = 'Email Settings';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#9881; Email Settings</h1>
    <span style="color:var(--muted);font-size:.85rem">Configure your personal outgoing email account</span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- Status banner -->
<div style="display:flex;align-items:center;gap:14px;background:var(--bg2);border:1px solid var(--border);
            border-radius:12px;padding:18px 22px;margin-bottom:24px">
    <?php if ($hasSMTP): ?>
    <div style="width:42px;height:42px;background:#10b981;border-radius:50%;display:flex;align-items:center;
                justify-content:center;font-size:1.2rem;flex-shrink:0">&#9989;</div>
    <div>
        <div style="font-weight:700;color:#fff;font-size:.95rem">Personal SMTP Connected</div>
        <div style="color:var(--muted);font-size:.82rem;margin-top:2px">
            Sending as <strong style="color:#a78bfa"><?= h($me['smtp_user']) ?></strong>
            via <strong style="color:#fff"><?= h($me['smtp_host']) ?>:<?= (int)$me['smtp_port'] ?></strong>
        </div>
    </div>
    <div style="margin-left:auto">
        <form method="POST" style="display:inline"
              onsubmit="return confirm('Remove your personal SMTP? Emails will use the shared account.')">
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-danger btn-sm">&#10006; Disconnect</button>
        </form>
    </div>
    <?php else: ?>
    <div style="width:42px;height:42px;background:#f59e0b;border-radius:50%;display:flex;align-items:center;
                justify-content:center;font-size:1.2rem;flex-shrink:0">&#9888;</div>
    <div>
        <div style="font-weight:700;color:#fff;font-size:.95rem">Not Configured</div>
        <div style="color:var(--muted);font-size:.82rem;margin-top:2px">
            Emails currently use the shared company SMTP account. Set up your personal account below.
        </div>
    </div>
    <?php endif; ?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start">

<!-- ===== SMTP SETTINGS FORM ===== -->
<div class="card" style="margin-bottom:0">
    <div class="card-head"><h2>&#128272; SMTP Credentials</h2></div>
    <div class="card-body">

        <!-- Quick presets -->
        <div style="margin-bottom:20px">
            <div style="font-size:.78rem;color:var(--muted);margin-bottom:8px;font-weight:600;text-transform:uppercase;letter-spacing:.5px">Quick presets</div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" onclick="applyPreset('smtp.gmail.com',587,'tls')"
                        style="background:var(--bg);border:1px solid var(--border);color:var(--text);padding:6px 14px;border-radius:8px;font-size:.8rem;cursor:pointer">
                    &#128247; Gmail
                </button>
                <button type="button" onclick="applyPreset('smtp.zoho.in',587,'tls')"
                        style="background:var(--bg);border:1px solid var(--border);color:var(--text);padding:6px 14px;border-radius:8px;font-size:.8rem;cursor:pointer">
                    &#128640; Zoho
                </button>
                <button type="button" onclick="applyPreset('smtp.hostinger.com',587,'tls')"
                        style="background:var(--bg);border:1px solid var(--border);color:var(--text);padding:6px 14px;border-radius:8px;font-size:.8rem;cursor:pointer">
                    &#127760; Hostinger
                </button>
                <button type="button" onclick="applyPreset('smtp.office365.com',587,'tls')"
                        style="background:var(--bg);border:1px solid var(--border);color:var(--text);padding:6px 14px;border-radius:8px;font-size:.8rem;cursor:pointer">
                    &#128203; Outlook
                </button>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="save">

            <div class="form-group" style="margin-bottom:14px">
                <label>SMTP Host *</label>
                <input type="text" id="smtp_host" name="smtp_host"
                       value="<?= h($me['smtp_host'] ?? '') ?>"
                       placeholder="e.g. smtp.gmail.com"
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px">
                <div class="form-group">
                    <label>Port *</label>
                    <input type="number" id="smtp_port" name="smtp_port"
                           value="<?= h($me['smtp_port'] ?? '587') ?>"
                           style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
                </div>
                <div class="form-group">
                    <label>Security</label>
                    <select id="smtp_secure" name="smtp_secure"
                            style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
                        <option value="tls" <?= ($me['smtp_secure'] ?? 'tls') === 'tls' ? 'selected' : '' ?>>TLS (port 587)</option>
                        <option value="ssl" <?= ($me['smtp_secure'] ?? '') === 'ssl' ? 'selected' : '' ?>>SSL (port 465)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px">
                <label>SMTP Username (your email address) *</label>
                <input type="email" id="smtp_user" name="smtp_user"
                       value="<?= h($me['smtp_user'] ?? '') ?>"
                       placeholder="e.g. mark@techcorp.com"
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>

            <div class="form-group" style="margin-bottom:8px">
                <label><?= $hasSMTP ? 'New Password (leave blank to keep existing)' : 'Password / App Password *' ?></label>
                <input type="password" name="smtp_pass"
                       placeholder="<?= $hasSMTP ? 'Leave blank to keep current' : 'Your email password or App Password' ?>"
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>
            <div style="font-size:.75rem;color:var(--muted);margin-bottom:18px;line-height:1.6">
                &#128274; Stored AES-256 encrypted. Never shown in plaintext after saving.<br>
                <strong style="color:#fff">Gmail:</strong> Use an <em>App Password</em>, not your normal password
                (Google Account → Security → App Passwords).
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;font-size:.92rem;justify-content:center">
                &#128190; Save Settings
            </button>
        </form>
    </div>
</div>

<!-- ===== HOW IT WORKS + TEST ===== -->
<div style="display:flex;flex-direction:column;gap:22px">

    <!-- Test send -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#9992; Test Connection</h2></div>
        <div class="card-body">
            <?php if ($hasSMTP): ?>
            <p style="color:var(--muted);font-size:.84rem;margin-bottom:16px;line-height:1.7">
                Send a test email to confirm your SMTP settings are working correctly.
                The email will be sent directly from <strong style="color:#a78bfa"><?= h($me['smtp_user']) ?></strong>.
            </p>
            <form method="POST">
                <input type="hidden" name="action" value="test">
                <div class="form-group" style="margin-bottom:12px">
                    <label>Send test to</label>
                    <input type="email" name="test_to"
                           placeholder="your personal email to verify"
                           style="width:100%;background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">
                    &#9992; Send Test Email
                </button>
            </form>
            <?php else: ?>
            <div class="empty-state" style="padding:24px 0">
                <div class="em-icon">&#9992;</div>
                <p>Save your SMTP settings first, then test the connection here.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Explanation card -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#128161; How Per-User Email Works</h2></div>
        <div class="card-body" style="font-size:.83rem;line-height:1.9;color:var(--muted)">
            <div style="display:flex;flex-direction:column;gap:12px">
                <div style="display:flex;gap:12px">
                    <span style="color:#a78bfa;font-size:1.1rem;flex-shrink:0">①</span>
                    <span>You enter your personal SMTP credentials here (once). The password is encrypted with AES-256 and stored in the database — never in plaintext.</span>
                </div>
                <div style="display:flex;gap:12px">
                    <span style="color:#a78bfa;font-size:1.1rem;flex-shrink:0">②</span>
                    <span>When you send an email from the CRM, PHPMailer opens a TLS connection to <strong style="color:#fff">your</strong> SMTP server and logs in as <strong style="color:#fff">you</strong>.</span>
                </div>
                <div style="display:flex;gap:12px">
                    <span style="color:#a78bfa;font-size:1.1rem;flex-shrink:0">③</span>
                    <span>The contact receives the email showing <strong style="color:#fff">your name and your email</strong> in the From field — not a shared company inbox.</span>
                </div>
                <div style="display:flex;gap:12px">
                    <span style="color:#a78bfa;font-size:1.1rem;flex-shrink:0">④</span>
                    <span>When the contact hits Reply, their response goes directly to <strong style="color:#a78bfa"><?= h($me['smtp_user'] ?: 'your email') ?></strong> — no shared inbox to monitor.</span>
                </div>
                <div style="display:flex;gap:12px">
                    <span style="color:#10b981;font-size:1.1rem;flex-shrink:0">⑤</span>
                    <span style="color:#10b981">If you haven't set this up, the system falls back to the shared company SMTP so email always works.</span>
                </div>
            </div>
        </div>
    </div>

</div><!-- /right col -->
</div><!-- /grid -->

<script>
function applyPreset(host, port, secure) {
    document.getElementById('smtp_host').value   = host;
    document.getElementById('smtp_port').value   = port;
    document.getElementById('smtp_secure').value = secure;
}
</script>

<?php require_once 'inc/footer.php'; ?>
