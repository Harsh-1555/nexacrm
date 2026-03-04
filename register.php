<?php
// ============================================================
//  register.php  —  Company self-signup with payment form
// ============================================================
session_start();

if (!empty($_SESSION['userid'])) { header("Location: dashboard.php"); exit; }

require_once 'config/Database.php';
require_once 'config/Prices.php';

$database = new Database();
$db = $database->getConnection();

// Load live prices from DB
$prices = getPrices($db);

$cycleLabel = [
    'monthly'    => 'Monthly',
    'halfyearly' => 'Every 6 Months',
    'yearly'     => 'Yearly',
];
$planLabel = [
    'starter'    => 'Starter',
    'pro'        => 'Pro',
    'enterprise' => 'Enterprise',
];
$planEmoji = ['starter' => '🌱', 'pro' => '🚀', 'enterprise' => '🎉'];

// Sanitise plan/cycle from GET (or POST on re-display)
$plan  = $_POST['plan']  ?? $_GET['plan']  ?? 'pro';
$cycle = $_POST['cycle'] ?? $_GET['cycle'] ?? 'monthly';
if (!array_key_exists($plan, $prices))     $plan  = 'pro';
if (!array_key_exists($cycle, $cycleLabel)) $cycle = 'monthly';
$price = $prices[$plan][$cycle];

function calcEndDate(string $cycle): string {
    $d = new DateTime();
    if ($cycle === 'monthly')        $d->modify('+1 month');
    elseif ($cycle === 'halfyearly') $d->modify('+6 months');
    else                             $d->modify('+1 year');
    return $d->format('Y-m-d');
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$errors  = [];
$success = false;

// ---- Handle form submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $company_name  = trim($_POST['company_name']  ?? '');
    $company_email = trim($_POST['company_email'] ?? '');
    $company_phone = trim($_POST['company_phone'] ?? '');
    $mgr_name      = trim($_POST['mgr_name']      ?? '');
    $mgr_email     = trim($_POST['mgr_email']     ?? '');
    $mgr_password  = trim($_POST['mgr_password']  ?? '');
    $mgr_confirm   = trim($_POST['mgr_confirm']   ?? '');

    // Payment fields
    $card_holder   = trim($_POST['card_holder']   ?? '');
    $card_number   = preg_replace('/\s+/', '', $_POST['card_number'] ?? '');
    $card_expiry   = trim($_POST['card_expiry']   ?? '');
    $card_cvv      = trim($_POST['card_cvv']      ?? '');

    // ---- Validate ----
    if (!$company_name)  $errors[] = 'Company name is required.';
    if (!$company_email || !filter_var($company_email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'A valid company email is required.';
    if (!$mgr_name)      $errors[] = 'Your full name is required.';
    if (!$mgr_email || !filter_var($mgr_email, FILTER_VALIDATE_EMAIL))
        $errors[] = 'A valid manager email is required.';
    if (strlen($mgr_password) < 6)
        $errors[] = 'Password must be at least 6 characters.';
    if ($mgr_password !== $mgr_confirm)
        $errors[] = 'Passwords do not match.';
    // Payment validation
    if (!$card_holder)   $errors[] = 'Cardholder name is required.';
    if (strlen($card_number) < 13 || !ctype_digit($card_number))
        $errors[] = 'Enter a valid card number (digits only).';
    if (!preg_match('/^\d{2}\/\d{2}$/', $card_expiry))
        $errors[] = 'Card expiry must be in MM/YY format.';
    if (!preg_match('/^\d{3,4}$/', $card_cvv))
        $errors[] = 'CVV must be 3 or 4 digits.';

    // Check email uniqueness
    if (!$errors) {
        $chk = $db->prepare("SELECT id FROM crm_users WHERE email=?");
        $chk->bind_param("s", $mgr_email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0)
            $errors[] = 'That email is already registered. Please log in instead.';
    }

    if (!$errors) {
        $card_last4 = substr($card_number, -4);
        $startDate  = date('Y-m-d');
        $endDate    = calcEndDate($cycle);

        // 1) Insert company
        $stmt = $db->prepare(
            "INSERT INTO companies (name,email,phone,plan,billing_cycle,price_paid,subscription_start,subscription_end,status)
             VALUES (?,?,?,?,?,?,?,?,1)"
        );
        $stmt->bind_param("sssssdss",
            $company_name, $company_email, $company_phone,
            $plan, $cycle, $price, $startDate, $endDate
        );
        $stmt->execute();
        $newCompanyId = $db->insert_id;

        // 2) Insert manager user
        $hash = md5($mgr_password);
        $stmt2 = $db->prepare(
            "INSERT INTO crm_users (company_id,name,email,password,role,status) VALUES (?,?,?,?,'manager',1)"
        );
        $stmt2->bind_param("isss", $newCompanyId, $mgr_name, $mgr_email, $hash);
        $stmt2->execute();

        // 3) Record payment (simulate as "paid" — in production, call payment gateway here)
        $paidAt = date('Y-m-d H:i:s');
        $stmt3 = $db->prepare(
            "INSERT INTO payments (company_id,amount,plan,billing_cycle,card_last4,card_holder,status,paid_at)
             VALUES (?,?,?,?,?,?,'paid',?)"
        );
        $stmt3->bind_param("idsssss",
            $newCompanyId, $price, $plan, $cycle, $card_last4, $card_holder, $paidAt
        );
        $stmt3->execute();

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Your Account | NEXACRM</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); }

.reg-nav {
    position: fixed; top: 0; left: 0; right: 0; z-index: 100; height: 64px;
    background: rgba(15,14,23,.95); backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(124,58,237,.2);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 48px;
}
.reg-nav .brand { font-size: 1.4rem; font-weight: 800; color: #fff; }
.reg-nav .brand span { color: #a78bfa; }
.reg-nav a.back { color: #8b87a8; font-size: .88rem; }

.reg-wrap {
    min-height: 100vh; padding: 84px 24px 60px;
    display: flex; align-items: flex-start; justify-content: center;
    gap: 28px; max-width: 1060px; margin: 0 auto;
}

.reg-form-box {
    flex: 1; max-width: 580px;
    background: rgba(26,24,40,.95);
    border: 1px solid rgba(124,58,237,.2);
    border-radius: 18px; padding: 38px 36px;
    box-shadow: 0 20px 60px rgba(0,0,0,.5);
}
.reg-form-box h1 { font-size: 1.5rem; font-weight: 800; color: #fff; margin-bottom: 4px; }
.reg-form-box .sub { color: var(--muted); font-size: .84rem; margin-bottom: 26px; }

.reg-section {
    font-size: .71rem; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;
    color: #a78bfa; margin: 22px 0 14px;
    padding-bottom: 8px; border-bottom: 1px solid rgba(124,58,237,.2);
}
.reg-section:first-of-type { margin-top: 0; }

.rf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.rf-full  { grid-column: 1 / -1; }

.rf-group { display: flex; flex-direction: column; gap: 5px; }
.rf-group label {
    font-size: .73rem; font-weight: 600; color: var(--muted);
    text-transform: uppercase; letter-spacing: .5px;
}
.rf-group input {
    background: rgba(255,255,255,.04);
    border: 1.5px solid rgba(124,58,237,.2);
    color: #fff; border-radius: 9px; padding: 10px 13px;
    font-size: .88rem; outline: none; font-family: inherit;
    transition: border-color .2s;
}
.rf-group input:focus {
    border-color: var(--purple);
    box-shadow: 0 0 0 3px rgba(124,58,237,.15);
}
.rf-group input::placeholder { color: #4a4660; }

/* card row */
.card-row { display: grid; grid-template-columns: 1fr 120px 90px; gap: 14px; }

/* payment section */
.payment-section {
    background: rgba(124,58,237,.06);
    border: 1px solid rgba(124,58,237,.2);
    border-radius: 12px; padding: 20px;
    margin-top: 22px;
}
.payment-section .ps-title {
    font-size: .82rem; font-weight: 700; color: #a78bfa;
    display: flex; align-items: center; gap: 6px; margin-bottom: 16px;
}
.secure-note {
    font-size: .73rem; color: var(--muted); margin-top: 12px;
    display: flex; align-items: center; gap: 5px;
}

.btn-register {
    width: 100%; padding: 14px;
    background: linear-gradient(90deg, #7c3aed, #a855f7);
    color: #fff; border: none; border-radius: 10px;
    font-size: .98rem; font-weight: 700; cursor: pointer;
    font-family: inherit; margin-top: 20px;
    transition: box-shadow .2s, transform .1s;
}
.btn-register:hover { box-shadow: 0 0 28px rgba(124,58,237,.55); transform: translateY(-1px); }

/* Plan summary sidebar */
.plan-summary { width: 270px; flex-shrink: 0; position: sticky; top: 88px; }
.ps-card {
    background: rgba(26,24,40,.95);
    border: 1px solid rgba(124,58,237,.3);
    border-radius: 16px; padding: 26px 22px;
}
.ps-card .psc-label {
    font-size: .7rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1px; color: #a78bfa; margin-bottom: 12px;
}
.ps-card .psc-plan { font-size: 1.3rem; font-weight: 800; color: #fff; margin-bottom: 6px; }
.ps-card .psc-price { font-size: 2.2rem; font-weight: 800; color: #fff; line-height: 1; }
.ps-card .psc-price sup { font-size: .85rem; vertical-align: top; margin-top: 6px; }
.ps-card .psc-cycle { font-size: .78rem; font-weight: 500; color: var(--muted); }
.ps-divider { border: none; border-top: 1px solid var(--border); margin: 14px 0; }
.ps-card .psc-note { font-size: .78rem; color: var(--muted); line-height: 1.8; }
.ps-card .psc-note strong { color: #6ee7b7; }
.ps-change { display:block; text-align:center; margin-top:14px; font-size:.78rem; color:#8b87a8; }
.ps-change a { color: #a78bfa; }

/* Success screen */
.success-wrap { width: 100%; display: flex; justify-content: center; padding: 60px 24px; }
.success-box {
    max-width: 500px; text-align: center;
    background: rgba(26,24,40,.95); border: 1px solid rgba(16,185,129,.3);
    border-radius: 18px; padding: 52px 40px;
    box-shadow: 0 20px 60px rgba(0,0,0,.5);
}
.success-box .si { font-size: 3.5rem; margin-bottom: 18px; }
.success-box h2 { font-size: 1.8rem; font-weight: 800; color: #fff; margin-bottom: 12px; }
.success-box p { color: var(--muted); font-size: .9rem; line-height: 1.7; margin-bottom: 10px; }
.success-box .receipt {
    background: rgba(255,255,255,.04); border: 1px solid var(--border);
    border-radius: 10px; padding: 16px; margin: 20px 0; text-align: left;
}
.success-box .receipt div { display: flex; justify-content: space-between; padding: 4px 0; font-size: .84rem; }
.success-box .receipt div span:first-child { color: var(--muted); }
.success-box .receipt div span:last-child  { color: #fff; font-weight: 600; }
.success-box .btn-go {
    display: inline-block; padding: 13px 32px;
    background: linear-gradient(90deg,#7c3aed,#a855f7); color: #fff;
    border-radius: 10px; font-weight: 700; font-size: .95rem; margin-top: 8px;
}
</style>
</head>
<body>

<nav class="reg-nav">
    <a href="index.php" class="brand">NEXA<span>CRM</span></a>
    <a href="pricing.php" class="back">&larr; Back to Pricing</a>
</nav>

<?php if ($success): ?>
<div class="reg-wrap success-wrap">
    <div class="success-box">
        <div class="si">🎉</div>
        <h2>You're all set!</h2>
        <p>Your account has been created and your payment has been processed.</p>
        <div class="receipt">
            <div><span>Plan</span><span><?= h($planEmoji[$plan] . ' ' . ucfirst($planLabel[$plan])) ?></span></div>
            <div><span>Billing</span><span><?= h($cycleLabel[$cycle]) ?></span></div>
            <div><span>Amount Paid</span><span>&#8377;<?= number_format($price, 2) ?></span></div>
            <div><span>Card</span><span>•••• •••• •••• <?= h(substr(preg_replace('/\s+/','', $_POST['card_number'] ?? ''), -4)) ?></span></div>
        </div>
        <a href="home.php" class="btn-go">Go to Login &rarr;</a>
    </div>
</div>

<?php else: ?>
<div class="reg-wrap">

    <!-- LEFT: Form -->
    <div class="reg-form-box">
        <h1>Create your account</h1>
        <p class="sub">Takes 2 minutes. Your card will be charged &#8377;<?= number_format($price, 2) ?> after the 14-day trial.</p>

        <?php if ($errors): ?>
        <div class="alert alert-error">
            <?php foreach($errors as $e): ?><?= h($e) ?><br><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="plan"  value="<?= h($plan) ?>">
            <input type="hidden" name="cycle" value="<?= h($cycle) ?>">

            <!-- Company -->
            <div class="reg-section">🏢 Your Company</div>
            <div class="rf-grid">
                <div class="rf-group rf-full">
                    <label>Company Name *</label>
                    <input type="text" name="company_name" value="<?= h($_POST['company_name'] ?? '') ?>" placeholder="Acme Corp" required>
                </div>
                <div class="rf-group">
                    <label>Company Email *</label>
                    <input type="email" name="company_email" value="<?= h($_POST['company_email'] ?? '') ?>" placeholder="hello@acme.com" required>
                </div>
                <div class="rf-group">
                    <label>Company Phone</label>
                    <input type="text" name="company_phone" value="<?= h($_POST['company_phone'] ?? '') ?>" placeholder="+1 555 000 0000">
                </div>
            </div>

            <!-- Manager account -->
            <div class="reg-section">👤 Your Manager Account</div>
            <div class="rf-grid">
                <div class="rf-group">
                    <label>Full Name *</label>
                    <input type="text" name="mgr_name" value="<?= h($_POST['mgr_name'] ?? '') ?>" placeholder="Jane Smith" required>
                </div>
                <div class="rf-group">
                    <label>Login Email *</label>
                    <input type="email" name="mgr_email" value="<?= h($_POST['mgr_email'] ?? '') ?>" placeholder="jane@acme.com" required>
                </div>
                <div class="rf-group">
                    <label>Password * (min 6 chars)</label>
                    <input type="password" name="mgr_password" placeholder="Create a password" required>
                </div>
                <div class="rf-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="mgr_confirm" placeholder="Repeat password" required>
                </div>
            </div>

            <!-- Payment -->
            <div class="payment-section">
                <div class="ps-title">💳 Payment Details</div>
                <div class="rf-grid">
                    <div class="rf-group rf-full">
                        <label>Cardholder Name *</label>
                        <input type="text" name="card_holder" value="<?= h($_POST['card_holder'] ?? '') ?>" placeholder="Name on card" required>
                    </div>
                    <div class="rf-group rf-full">
                        <label>Card Number *</label>
                        <input type="text" name="card_number" value="<?= h($_POST['card_number'] ?? '') ?>" placeholder="1234 5678 9012 3456" maxlength="19" required>
                    </div>
                </div>
                <div class="card-row" style="margin-top:14px">
                    <div class="rf-group">
                        <label>Expiry (MM/YY) *</label>
                        <input type="text" name="card_expiry" value="<?= h($_POST['card_expiry'] ?? '') ?>" placeholder="08/28" maxlength="5" required>
                    </div>
                    <div class="rf-group">
                        <label>CVV *</label>
                        <input type="text" name="card_cvv" value="" placeholder="123" maxlength="4" required>
                    </div>
                </div>
                <div class="secure-note">🔒 Your payment is secure. We only store the last 4 digits of your card.</div>
            </div>

            <button type="submit" class="btn-register">
                ✓ Create Account &amp; Pay &#8377;<?= number_format($price, 2) ?> &rarr;
            </button>

            <p style="text-align:center;margin-top:14px;font-size:.77rem;color:var(--muted)">
                Already have an account? <a href="home.php" style="color:#a78bfa">Log in here</a>
            </p>
        </form>
    </div>

    <!-- RIGHT: Plan summary -->
    <div class="plan-summary">
        <div class="ps-card">
            <div class="psc-label">Your Plan</div>
            <div class="psc-plan"><?= h($planEmoji[$plan] . ' ' . ucfirst($planLabel[$plan])) ?></div>
            <div class="psc-price">
                <sup>&#8377;</sup><?= number_format($price, 2) ?>
                <span class="psc-cycle"> / <?= h($cycleLabel[$cycle]) ?></span>
            </div>
            <hr class="ps-divider">
            <div class="psc-note">
                <strong>✓ 14-day free trial</strong><br>
                Billed <?= h(strtolower($cycleLabel[$cycle])) ?><br>
                Cancel anytime
            </div>
        </div>
        <span class="ps-change">Wrong plan? <a href="pricing.php">Change &rarr;</a></span>
    </div>

</div>
<?php endif; ?>

</body>
</html>
