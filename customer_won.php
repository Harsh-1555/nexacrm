<?php
// ============================================================
//  customer_won.php — Won & Lost Deals view
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';

$database = new Database();
$db       = $database->getConnection();
$user     = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$cid = (int)$_SESSION['company_id'];
$uid = (int)$_SESSION['userid'];

// ✅ Keep alias 'o' consistent
$roleFilter   = $_SESSION['role'] === 'sales' ? " AND o.assigned_to = $uid" : "";
$tenantFilter = "AND o.company_id = $cid";

$wonResult = $db->query(
    "SELECT o.*, c.first_name, c.last_name, c.company, c.email, c.phone, u.name as rep_name
     FROM crm_opportunity o
     LEFT JOIN crm_contact c ON o.contact_id  = c.id
     LEFT JOIN crm_users   u ON o.assigned_to = u.id
     WHERE o.stage='Won' $tenantFilter $roleFilter ORDER BY o.close_date DESC"
);

$lostResult = $db->query(
    "SELECT o.*, c.first_name, c.last_name, c.company, u.name as rep_name
     FROM crm_opportunity o
     LEFT JOIN crm_contact c ON o.contact_id  = c.id
     LEFT JOIN crm_users   u ON o.assigned_to = u.id
     WHERE o.stage='Lost' $tenantFilter $roleFilter ORDER BY o.close_date DESC"
);

// ✅ FIXED HERE: Added alias 'o'
$totalWonRes = $db->query(
    "SELECT SUM(o.value) as total 
     FROM crm_opportunity o
     WHERE o.stage='Won' AND o.company_id=$cid $roleFilter"
);

$totalWon = $totalWonRes->fetch_assoc()['total'] ?? 0;

$pageTitle = 'Won Deals';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#127942; Won Deals</h1>
    <span style="color:#6ee7b7;font-weight:700;font-size:1.1rem;">
        Total Won: &#8377;<?= number_format($totalWon, 0) ?>
    </span>
</div>

<!-- Won Deals -->
<div class="card">
    <div class="card-head">
        <h2 style="color:#6ee7b7">&#9989; Won Deals</h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $wonResult->num_rows ?> deal(s)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Deal</th><th>Contact</th><th>Company</th>
                    <th>Email</th><th>Phone</th><th>Value</th><th>Close Date</th>
                    <?php if ($_SESSION['role'] === 'manager'): ?><th>Sales Rep</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $wonResult->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><strong style="color:#6ee7b7"><?= h($row['title']) ?></strong></td>
                <td><?= h(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: '—' ?></td>
                <td><?= h($row['company'] ?? '—') ?></td>
                <td><?= $row['email'] ? '<a href="mailto:'.h($row['email']).'" style="color:var(--primary)">'.h($row['email']).'</a>' : '—' ?></td>
                <td><?= $row['phone'] ? '<a href="tel:'.h($row['phone']).'" style="color:var(--primary)">'.h($row['phone']).'</a>' : '—' ?></td>
                <td style="color:#6ee7b7;font-weight:700">&#8377;<?= number_format($row['value'], 0) ?></td>
                <td><?= h($row['close_date'] ?: '—') ?></td>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <?php endif; ?>
            </tr>
            <?php endwhile; if ($count === 0): ?>
            <tr><td colspan="9"><div class="empty-state"><div class="em-icon">&#127942;</div><p>No won deals yet. Mark an opportunity as Won to see it here.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Lost Deals -->
<div class="card">
    <div class="card-head">
        <h2 style="color:#f87171">&#10060; Lost Deals</h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $lostResult->num_rows ?> deal(s)</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Deal</th><th>Contact</th><th>Company</th><th>Value</th><th>Close Date</th>
                    <?php if ($_SESSION['role'] === 'manager'): ?><th>Sales Rep</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $lcount = 0; while ($row = $lostResult->fetch_assoc()): $lcount++; ?>
            <tr style="opacity:.7">
                <td><?= $row['id'] ?></td>
                <td><?= h($row['title']) ?></td>
                <td><?= h(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: '—' ?></td>
                <td><?= h($row['company'] ?? '—') ?></td>
                <td style="color:#f87171">&#8377;<?= number_format($row['value'], 0) ?></td>
                <td><?= h($row['close_date'] ?: '—') ?></td>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <?php endif; ?>
            </tr>
            <?php endwhile; if ($lcount === 0): ?>
            <tr><td colspan="7"><div class="empty-state"><div class="em-icon">&#10060;</div><p>No lost deals.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($count > 0): ?>
<div class="card" style="background:rgba(16,185,129,.06);border-color:rgba(16,185,129,.2)">
    <div class="card-body">
        <p style="color:#6ee7b7;text-align:center;font-size:1rem;font-weight:600;margin:0">
            &#127881; <?= $count ?> deal(s) closed — Total revenue: <strong>&#8377;<?= number_format($totalWon, 0) ?></strong>
        </p>
    </div>
</div>
<?php endif; ?>

<?php require_once 'inc/footer.php'; ?>