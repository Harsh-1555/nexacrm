<?php
// ============================================================
//  admin/plans.php  —  Super admin edits plan pricing
// ============================================================
session_start();

if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plans  = ['starter', 'pro', 'enterprise'];
    $cycles = ['monthly', 'halfyearly', 'yearly'];
    $errors = [];

    foreach ($plans as $plan) {
        foreach ($cycles as $cycle) {
            $key   = $plan . '_' . $cycle;
            $price = floatval($_POST[$key] ?? 0);
            if ($price <= 0) {
                $errors[] = "Price for " . ucfirst($plan) . "/" . ucfirst($cycle) . " must be > 0.";
                continue;
            }
            $stmt = $db->prepare(
                "INSERT INTO plan_prices (plan,billing_cycle,price)
                 VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE price=VALUES(price), updated_at=NOW()"
            );
            $stmt->bind_param("ssd", $plan, $cycle, $price);
            $stmt->execute();
        }
    }

    if ($errors) {
        $msg = implode(' ', $errors); $msgType = 'error';
    } else {
        $msg = 'Plan prices updated. Changes are live immediately on the pricing and signup pages.';
        header("Location: plans.php?msg=" . urlencode($msg)); exit;
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = 'success'; }

$rows = $db->query("SELECT plan, billing_cycle, price, updated_at FROM plan_prices ORDER BY plan, billing_cycle");
$currentPrices = [];
while ($r = $rows->fetch_assoc()) {
    $currentPrices[$r['plan']][$r['billing_cycle']] = $r;
}

$defaults = [
    'starter'    => ['monthly'=>19,  'halfyearly'=>99,  'yearly'=>179],
    'pro'        => ['monthly'=>49,  'halfyearly'=>259, 'yearly'=>469],
    'enterprise' => ['monthly'=>99,  'halfyearly'=>519, 'yearly'=>939],
];

function getPrice($cp, $plan, $cycle, $def): float {
    return isset($cp[$plan][$cycle]) ? (float)$cp[$plan][$cycle]['price'] : (float)$def[$plan][$cycle];
}

$plans  = ['starter', 'pro', 'enterprise'];
$cycles = ['monthly', 'halfyearly', 'yearly'];
$cycleLabel = ['monthly' => 'Monthly', 'halfyearly' => '6-Monthly', 'yearly' => 'Yearly'];
$planDesc = [
    'starter'    => 'Up to 3 users, 500 contacts',
    'pro'        => 'Up to 10 users, 5,000 contacts',
    'enterprise' => 'Unlimited users & contacts',
];
$planEmoji = ['starter' => '&#127807;', 'pro' => '&#128640;', 'enterprise' => '&#127881;'];

$pageTitle = 'Plan Pricing';
include '../inc/admin_header.php';
?>

<div class="page-header">
    <h1>&#128181; Plan Pricing</h1>
    <span style="color:var(--muted);font-size:.83rem">Changes go live immediately on the pricing &amp; signup pages</span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<div class="alert alert-info">
    &#128161; Prices shown here are displayed live on the public <strong>pricing page</strong> and the <strong>signup form</strong>.
    Existing subscriptions are not affected.
</div>

<form method="POST" style="margin-top:4px">
<div style="display:grid;gap:22px">
<?php foreach ($plans as $plan): ?>
<div class="card">
    <div class="card-head">
        <h2><?= $planEmoji[$plan] ?>&nbsp;<?= ucfirst($plan) ?> Plan</h2>
        <span style="color:var(--muted);font-size:.78rem"><?= $planDesc[$plan] ?></span>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:20px">
            <?php foreach ($cycles as $cycle):
                $price = getPrice($currentPrices, $plan, $cycle, $defaults);
                $key   = $plan . '_' . $cycle;
                $updAt = $currentPrices[$plan][$cycle]['updated_at'] ?? null;
            ?>
            <div>
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--muted);margin-bottom:8px">
                    <?= $cycleLabel[$cycle] ?>
                </div>
                <div style="display:flex;align-items:center;background:var(--bg);border:1.5px solid var(--border);border-radius:9px;overflow:hidden">
                    <span style="padding:10px 12px;background:rgba(124,58,237,.15);color:#a78bfa;font-weight:700;font-size:.95rem;border-right:1px solid var(--border)">&#8377;</span>
                    <input type="number" name="<?= $key ?>"
                           value="<?= number_format($price, 2, '.', '') ?>"
                           min="1" step="0.01" required
                           style="flex:1;background:transparent;border:none;outline:none;color:#fff;font-size:1rem;font-weight:700;padding:10px 12px;font-family:inherit">
                </div>
                <?php if ($updAt): ?>
                <div style="font-size:.68rem;color:var(--muted);margin-top:4px">Updated: <?= date('d M Y', strtotime($updAt)) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<div style="margin-top:24px">
    <button type="submit" class="btn btn-primary" style="padding:12px 32px;font-size:.92rem">
        &#128204; Save All Prices
    </button>
    <span style="color:var(--muted);font-size:.8rem;margin-left:14px">All 9 prices saved at once</span>
</div>
</form>

<?php include '../inc/footer.php'; ?>
