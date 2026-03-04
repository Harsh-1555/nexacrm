<?php
// ============================================================
//  mail.php  —  Compose & Send email (per-user SMTP)
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'config/Mailer.php';
require_once 'class/User.php';

$database = new Database();
$db       = $database->getConnection();
$user     = new User($db);

if (!$user->loggedIn()) { header('Location: home.php'); exit; }

$cid = (int)$_SESSION['company_id'];
$uid = (int)$_SESSION['userid'];

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

// Load this user's SMTP row so we know their configured address
$meRes       = $db->query("SELECT name, email, smtp_host, smtp_port, smtp_user FROM crm_users WHERE id=$uid LIMIT 1");
$me          = $meRes->fetch_assoc();
$hasPersonal = !empty($me['smtp_host']) && !empty($me['smtp_user']);
$fromDisplay = $hasPersonal ? $me['smtp_user'] : MAIL_FROM;
$fromMode    = $hasPersonal ? 'personal' : 'shared';

// Load contacts for recipient picker
$role = $_SESSION['role'];
if ($role === 'manager') {
    $contacts = $db->query(
        "SELECT id, first_name, last_name, email FROM crm_contact
         WHERE company_id=$cid AND email!='' ORDER BY first_name"
    );
} else {
    $contacts = $db->query(
        "SELECT id, first_name, last_name, email FROM crm_contact
         WHERE company_id=$cid AND assigned_to=$uid AND email!='' ORDER BY first_name"
    );
}

$msg     = '';
$msgType = 'success';
$errors  = [];

// Sent mail log
$mailLog = $db->query(
    "SELECT ml.*, c.first_name, c.last_name
     FROM mail_log ml
     LEFT JOIN crm_contact c ON ml.contact_id = c.id
     WHERE ml.company_id = $cid
     ORDER BY ml.sent_at DESC LIMIT 30"
);

// ---- Handle send ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_email    = trim($_POST['to_email']    ?? '');
    $to_name     = trim($_POST['to_name']     ?? '');
    $contact_id  = (int)($_POST['contact_id'] ?? 0);
    $subject     = trim($_POST['subject']     ?? '');
    $body_text   = trim($_POST['body']        ?? '');
    $send_as_html= !empty($_POST['html_mode']);

    if (!$to_email || !filter_var($to_email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'A valid recipient email is required.';
    if (!$subject)
        $errors[] = 'Subject is required.';
    if (!$body_text)
        $errors[] = 'Message body is required.';

    if (!$errors) {
        try {
            // getUserMailer: uses personal SMTP if configured, else shared fallback
            $result = getUserMailer($db);
            $mail   = $result['mailer'];
            $mode   = $result['mode'];

            $mail->addAddress($to_email, $to_name);
            $mail->Subject = $subject;

            if ($send_as_html) {
                $mail->isHTML(true);
                $mail->Body    = '<div style="font-family:Inter,sans-serif;line-height:1.7;color:#333">'
                                 . nl2br(h($body_text)) . '</div>';
                $mail->AltBody = $body_text;
            } else {
                $mail->isHTML(false);
                $mail->Body = $body_text;
            }

            $mail->send();

            // Log to DB
            $subjectDb = $db->real_escape_string($subject);
            $bodyDb    = $db->real_escape_string(substr($body_text, 0, 500));
            $toEmailDb = $db->real_escape_string($to_email);
            $toNameDb  = $db->real_escape_string($to_name);
            $modeDb    = $db->real_escape_string($mode);
            $db->query(
                "INSERT INTO mail_log (company_id, sender_id, contact_id, to_email, to_name, subject, body_preview, sent_at)
                 VALUES ($cid, $uid, " . ($contact_id ?: 'NULL') . ",
                         '$toEmailDb', '$toNameDb', '$subjectDb', '$bodyDb', NOW())"
            );

            $msg     = "Email sent successfully to {$to_email}!" . ($mode === 'shared' ? ' (via shared account)' : '');
            $msgType = 'success';

        } catch (\PHPMailer\PHPMailer\Exception $e) {
            $errors[] = 'Mail error: ' . $e->getMessage();
        } catch (\Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }

    if ($errors) { $msg = implode(' ', $errors); $msgType = 'error'; }

    // Reload log
    $mailLog = $db->query(
        "SELECT ml.*, c.first_name, c.last_name
         FROM mail_log ml
         LEFT JOIN crm_contact c ON ml.contact_id = c.id
         WHERE ml.company_id = $cid
         ORDER BY ml.sent_at DESC LIMIT 30"
    );
}

// Pre-fill if ?contact_id=X or ?to_email=X (from contact page quick-action)
$prefill = null;
if (isset($_GET['contact_id'])) {
    $pid = (int)$_GET['contact_id'];
    $pr  = $db->query("SELECT first_name, last_name, email FROM crm_contact WHERE id=$pid AND company_id=$cid LIMIT 1");
    if ($pr && $pr->num_rows) { $prefill = $pr->fetch_assoc(); }
}

$pageTitle = 'Send Email';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#9993; Send Email</h1>
    <span style="color:var(--muted);font-size:.85rem">Compose and send from your personal email account</span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;align-items:start">

<!-- ===== COMPOSE ===== -->
<div class="card" style="margin-bottom:0">
    <div class="card-head"><h2>&#9999; Compose</h2></div>
    <div class="card-body">

        <!-- Sender identity panel -->
        <?php if ($hasPersonal): ?>
        <div style="background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.25);
                    border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:.82rem;line-height:1.9">
            <div style="display:flex;justify-content:space-between;align-items:center">
                <div>
                    <div style="display:flex;gap:8px;align-items:baseline">
                        <span style="color:var(--muted);min-width:50px">From:</span>
                        <span style="color:#fff;font-weight:700"><?= h($me['name']) ?> &lt;<?= h($me['smtp_user']) ?>&gt;</span>
                    </div>
                    <div style="display:flex;gap:8px;align-items:baseline">
                        <span style="color:var(--muted);min-width:50px">Via:</span>
                        <span style="color:#6ee7b7"><?= h($me['smtp_host']) ?>:<?= (int)$me['smtp_port'] ?></span>
                    </div>
                </div>
                <span style="background:#10b981;color:#fff;font-size:.7rem;font-weight:700;
                             padding:3px 10px;border-radius:20px;flex-shrink:0">&#9989; Personal</span>
            </div>
            <div style="color:var(--muted);font-size:.74rem;margin-top:8px">
                The contact will see <strong style="color:#fff"><?= h($me['name']) ?></strong> in their inbox.
                Replies come directly to <strong style="color:#6ee7b7"><?= h($me['smtp_user']) ?></strong>.
            </div>
        </div>
        <?php else: ?>
        <div style="background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.25);
                    border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:.82rem;line-height:1.7">
            <div style="font-weight:700;color:#fbbf24;margin-bottom:4px">&#9888; Using Shared Account</div>
            <div style="color:var(--muted)">
                Your personal SMTP is not set up yet. Emails will go from the shared company account.
                <a href="email_settings.php" style="color:#a78bfa;font-weight:600">Set up your email &rarr;</a>
            </div>
        </div>
        <?php endif; ?>

        <form method="POST">
            <!-- Contact picker -->
            <div class="form-group" style="margin-bottom:16px">
                <label>Pick a Contact</label>
                <select id="contact_picker" name="contact_id"
                        style="width:100%;background:var(--bg);border:1.5px solid var(--border);
                               color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
                    <option value="">— Type manually or pick a contact —</option>
                    <?php
                    $allContacts = [];
                    while ($c = $contacts->fetch_assoc()) { $allContacts[] = $c; }
                    foreach ($allContacts as $c):
                        $sel = ($prefill && $prefill['email'] === $c['email']) ? 'selected' : '';
                    ?>
                    <option value="<?= $c['id'] ?>"
                            data-email="<?= h($c['email']) ?>"
                            data-name="<?= h($c['first_name'].' '.$c['last_name']) ?>"
                            <?= $sel ?>>
                        <?= h($c['first_name'].' '.$c['last_name']) ?> — <?= h($c['email']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <script>
                document.getElementById('contact_picker').addEventListener('change', function() {
                    var o = this.options[this.selectedIndex];
                    document.getElementById('to_email').value = o.dataset.email || '';
                    document.getElementById('to_name').value  = o.dataset.name  || '';
                });
                (function(){
                    var s = document.getElementById('contact_picker');
                    if (s.selectedIndex > 0) {
                        var o = s.options[s.selectedIndex];
                        document.getElementById('to_email').value = o.dataset.email || '';
                        document.getElementById('to_name').value  = o.dataset.name  || '';
                    }
                })();
                </script>
            </div>

            <div class="form-group" style="margin-bottom:14px">
                <label>To (Email) *</label>
                <input type="email" id="to_email" name="to_email"
                    value="<?= h($_POST['to_email'] ?? ($prefill['email'] ?? ($_GET['to_email'] ?? ''))) ?>"   
                    placeholder="recipient@example.com" required
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);
                              color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label>To (Name)</label>
                <input type="text" id="to_name" name="to_name"
                       value="<?= h($_POST['to_name'] ?? ($prefill ? $prefill['first_name'].' '.$prefill['last_name'] : ($_GET['to_name'] ?? ''))) ?>"
                       placeholder="Recipient name"
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);
                              color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>
            <div class="form-group" style="margin-bottom:14px">
                <label>Subject *</label>
                <input type="text" name="subject"
                       value="<?= h($_POST['subject'] ?? '') ?>"
                       placeholder="Email subject line" required
                       style="width:100%;background:var(--bg);border:1.5px solid var(--border);
                              color:var(--text);border-radius:8px;padding:9px 12px;font-family:inherit;outline:none">
            </div>
            <div class="form-group" style="margin-bottom:16px">
                <label>Message *</label>
                <textarea name="body" rows="9" required
                          placeholder="Write your message here…"
                          style="width:100%;background:var(--bg);border:1.5px solid var(--border);
                                 color:var(--text);border-radius:8px;padding:9px 12px;
                                 font-family:inherit;outline:none;resize:vertical"><?= h($_POST['body'] ?? '') ?></textarea>
            </div>
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:18px">
                <input type="checkbox" name="html_mode" id="html_mode" value="1"
                       <?= !empty($_POST['html_mode']) ? 'checked' : '' ?>
                       style="width:16px;height:16px;accent-color:var(--purple)">
                <label for="html_mode" style="color:var(--muted);font-size:.82rem;cursor:pointer">
                    Send as HTML email
                </label>
            </div>

            <button type="submit" class="btn btn-primary"
                    style="width:100%;padding:13px;font-size:.92rem;justify-content:center">
                &#9993; Send Email
            </button>
        </form>
    </div>
</div>

<!-- ===== SENT LOG ===== -->
<div class="card" style="margin-bottom:0">
    <div class="card-head">
        <h2>&#128236; Sent Emails (Last 30)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>To</th>
                    <th>Subject</th>
                    <th>Sent By</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $logCount = 0;
            if ($mailLog):
                while ($row = $mailLog->fetch_assoc()):
                    $logCount++;
                    $sRes  = $db->query("SELECT name, smtp_user, email FROM crm_users WHERE id={$row['sender_id']} LIMIT 1");
                    $sRow  = $sRes ? $sRes->fetch_assoc() : [];
                    $sName = $sRow['name']      ?? '—';
                    $sFrom = $sRow['smtp_user'] ?: ($sRow['email'] ?? '');
            ?>
            <tr>
                <td>
                    <div style="font-weight:600;color:#fff;font-size:.82rem"><?= h($row['to_name'] ?: $row['to_email']) ?></div>
                    <div style="font-size:.74rem;color:var(--muted)"><?= h($row['to_email']) ?></div>
                </td>
                <td style="font-size:.82rem">
                    <?= h(mb_strimwidth($row['subject'], 0, 40, '…')) ?>
                    <?php if ($row['body_preview']): ?>
                    <div style="font-size:.72rem;color:var(--muted);margin-top:2px">
                        <?= h(mb_strimwidth($row['body_preview'], 0, 55, '…')) ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td style="font-size:.8rem">
                    <div style="color:#fff;font-weight:600"><?= h($sName) ?></div>
                    <?php if ($sFrom): ?>
                    <div style="font-size:.73rem;color:#a78bfa">&#9993; <?= h($sFrom) ?></div>
                    <?php endif; ?>
                </td>
                <td style="font-size:.78rem;color:var(--muted)"><?= date('d M y, H:i', strtotime($row['sent_at'])) ?></td>
            </tr>
            <?php
                endwhile;
            endif;
            if ($logCount === 0): ?>
            <tr><td colspan="4">
                <div class="empty-state">
                    <div class="em-icon">&#9993;</div>
                    <p>No emails sent yet.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div><!-- /grid -->

<?php require_once 'inc/footer.php'; ?>
