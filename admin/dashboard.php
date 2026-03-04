<?php
session_start();
if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();
function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

// Platform-wide counts
$totalCompanies  = $db->query("SELECT COUNT(*) as c FROM companies")->fetch_assoc()['c'];
$activeCompanies = $db->query("SELECT COUNT(*) as c FROM companies WHERE status=1")->fetch_assoc()['c'];
$totalUsers      = $db->query("SELECT COUNT(*) as c FROM crm_users")->fetch_assoc()['c'];
$totalContacts   = $db->query("SELECT COUNT(*) as c FROM crm_contact")->fetch_assoc()['c'];
$totalRevenue    = $db->query("SELECT SUM(amount) as v FROM payments WHERE status='paid'")->fetch_assoc()['v'] ?? 0;
$pendingPayments = $db->query("SELECT COUNT(*) as c FROM payments WHERE status='pending'")->fetch_assoc()['c'];

// ---- Chart data: signups per month (last 6 months) ----
$signupData = [];
for ($i = 5; $i >= 0; $i--) {
    $m     = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $res   = $db->query("SELECT COUNT(*) as c FROM companies WHERE DATE_FORMAT(created_at,'%Y-%m')='$m'");
    $signupData[] = ['label' => $label, 'value' => (int)$res->fetch_assoc()['c']];
}

// ---- Chart data: revenue per month (last 6 months) ----
$revenueData = [];
for ($i = 5; $i >= 0; $i--) {
    $m     = date('Y-m', strtotime("-$i months"));
    $label = date('M', strtotime("-$i months"));
    $res   = $db->query("SELECT SUM(amount) as v FROM payments WHERE status='paid' AND DATE_FORMAT(paid_at,'%Y-%m')='$m'");
    $revenueData[] = ['label' => $label, 'value' => (float)($res->fetch_assoc()['v'] ?? 0)];
}

// ---- Plan distribution ----
$planDist = [];
$pdRes = $db->query("SELECT plan, COUNT(*) as c FROM companies GROUP BY plan");
while ($r = $pdRes->fetch_assoc()) { $planDist[$r['plan']] = (int)$r['c']; }

// Recent companies
$recentCompanies = $db->query(
    "SELECT c.*, (SELECT COUNT(*) FROM crm_users u WHERE u.company_id=c.id) as user_count
     FROM companies c ORDER BY c.id DESC LIMIT 5"
);

// SVG bar chart helper
function svgBarChart(array $data, string $color, string $valuePrefix = ''): string {
    $w = 560; $h = 160; $pad = 40; $barPad = 14;
    $n = count($data);
    if ($n === 0) return '';

    $maxVal = max(array_column($data, 'value'));
    if ($maxVal === 0) $maxVal = 1;
    $barW = ($w - $pad * 2 - $barPad * ($n - 1)) / $n;
    $chartH = $h - 40; // leave room for labels

    $out = "<svg viewBox=\"0 0 $w $h\" xmlns=\"http://www.w3.org/2000/svg\" style=\"width:100%;height:auto\">";
    // Grid lines
    for ($g = 0; $g <= 4; $g++) {
        $y = 10 + ($chartH - 10) * (1 - $g / 4);
        $out .= "<line x1=\"$pad\" y1=\"$y\" x2=\"" . ($w - $pad) . "\" y2=\"$y\" stroke=\"rgba(255,255,255,0.06)\" stroke-width=\"1\"/>";
    }

    foreach ($data as $i => $item) {
        $bh   = max(3, ($item['value'] / $maxVal) * ($chartH - 10));
        $x    = $pad + $i * ($barW + $barPad);
        $y    = 10 + ($chartH - 10) - $bh;
        $cx   = $x + $barW / 2;

        // Bar with rounded top
        $r = min(5, $barW / 4);
        $out .= "<rect x=\"$x\" y=\"$y\" width=\"$barW\" height=\"$bh\" rx=\"$r\" fill=\"$color\" opacity=\"0.85\"/>";

        // Value label on top
        $valText = $valuePrefix . ($valuePrefix ? number_format($item['value']) : $item['value']);
        $out .= "<text x=\"$cx\" y=\"" . ($y - 5) . "\" text-anchor=\"middle\" font-size=\"10\" fill=\"#e2e0f0\" font-family=\"Inter,sans-serif\" font-weight=\"600\">";
        if ($item['value'] > 0) $out .= $valText;
        $out .= "</text>";

        // Month label at bottom
        $out .= "<text x=\"$cx\" y=\"" . ($h - 6) . "\" text-anchor=\"middle\" font-size=\"10\" fill=\"#8b87a8\" font-family=\"Inter,sans-serif\">{$item['label']}</text>";
    }

    $out .= "</svg>";
    return $out;
}

$pageTitle = 'Admin Dashboard';
include '../inc/admin_header.php';
?>

<div class="page-header">
    <h1>&#9783; Platform Dashboard</h1>
    <span style="color:var(--muted);font-size:.85rem">Welcome, <?= h($_SESSION['admin_name']) ?></span>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="ic ic-purple">&#127970;</div>
        <div><div class="num"><?= $totalCompanies ?></div><div class="lbl">Total Companies</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-green">&#9989;</div>
        <div><div class="num"><?= $activeCompanies ?></div><div class="lbl">Active Tenants</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-blue">&#128101;</div>
        <div><div class="num"><?= $totalUsers ?></div><div class="lbl">Total CRM Users</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-orange">&#128100;</div>
        <div><div class="num"><?= $totalContacts ?></div><div class="lbl">Total Contacts</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-green">&#128178;</div>
        <div><div class="num">&#8377;<?= number_format($totalRevenue) ?></div><div class="lbl">Total Revenue</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-pink">&#9203;</div>
        <div><div class="num"><?= $pendingPayments ?></div><div class="lbl">Pending Payments</div></div>
    </div>
</div>

<!-- Charts row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-bottom:24px">

    <!-- Signups chart -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#128202; Company Signups (Last 6 Months)</h2></div>
        <div class="card-body" style="padding:16px 20px">
            <?= svgBarChart($signupData, 'url(#purpleGrad)') ?>
            <svg width="0" height="0"><defs>
                <linearGradient id="purpleGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#a855f7"/>
                    <stop offset="100%" stop-color="#7c3aed"/>
                </linearGradient>
            </defs></svg>
        </div>
    </div>

    <!-- Revenue chart -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#128178; Monthly Revenue (Last 6 Months)</h2></div>
        <div class="card-body" style="padding:16px 20px">
            <?= svgBarChart($revenueData, 'url(#greenGrad)', '&#8377;') ?>
            <svg width="0" height="0"><defs>
                <linearGradient id="greenGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#34d399"/>
                    <stop offset="100%" stop-color="#059669"/>
                </linearGradient>
            </defs></svg>
        </div>
    </div>

</div>

<!-- Plan Distribution + Quick Links row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-bottom:24px">

    <!-- Plan distribution -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#127942; Plan Distribution</h2></div>
        <div class="card-body">
            <?php
            $planColors = ['starter'=>'#3b82f6','pro'=>'#a855f7','enterprise'=>'#f59e0b'];
            $planEmoji  = ['starter'=>'🌱','pro'=>'🚀','enterprise'=>'🎉'];
            $total = array_sum($planDist) ?: 1;
            foreach (['starter','pro','enterprise'] as $p):
                $count = $planDist[$p] ?? 0;
                $pct   = round($count / $total * 100);
                $col   = $planColors[$p];
            ?>
            <div style="margin-bottom:16px">
                <div style="display:flex;justify-content:space-between;margin-bottom:5px;font-size:.84rem">
                    <span><?= $planEmoji[$p] ?> <?= ucfirst($p) ?></span>
                    <span style="color:#fff;font-weight:700"><?= $count ?> (<?= $pct ?>%)</span>
                </div>
                <div style="background:var(--bg);border-radius:8px;height:8px;overflow:hidden">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $col ?>;border-radius:8px;transition:width .4s"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Quick links -->
    <div class="card" style="margin-bottom:0">
        <div class="card-head"><h2>&#9889; Quick Actions</h2></div>
        <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <a href="companies.php" class="btn btn-primary" style="justify-content:center;padding:14px 10px">&#127970; Companies</a>
            <a href="users.php"     class="btn btn-edit"    style="justify-content:center;padding:14px 10px">&#128101; All Users</a>
            <a href="payments.php"  class="btn btn-edit"    style="justify-content:center;padding:14px 10px">&#128176; Payments</a>
            <a href="plans.php"     class="btn btn-edit"    style="justify-content:center;padding:14px 10px">&#128181; Plan Pricing</a>
        </div>
    </div>

</div>

<!-- Recent companies table -->
<div class="card">
    <div class="card-head">
        <h2>&#127970; Recent Companies</h2>
        <a href="companies.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Company</th><th>Plan</th><th>Billing</th><th>Users</th><th>Status</th><th>Joined</th></tr>
            </thead>
            <tbody>
            <?php while ($row = $recentCompanies->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td>
                    <div style="font-weight:600;color:#fff"><?= h($row['name']) ?></div>
                    <div style="font-size:.74rem;color:var(--muted)"><?= h($row['email']) ?></div>
                </td>
                <td><span class="badge badge-<?= $row['plan'] ?>"><?= ucfirst($row['plan']) ?></span></td>
                <td style="font-size:.82rem"><?= ucfirst($row['billing_cycle'] ?? '—') ?></td>
                <td><?= $row['user_count'] ?></td>
                <td><?= $row['status'] ? '<span class="badge badge-customer">Active</span>' : '<span class="badge badge-lost">Suspended</span>' ?></td>
                <td style="font-size:.8rem"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../inc/footer.php'; ?>
