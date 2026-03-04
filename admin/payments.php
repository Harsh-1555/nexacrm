<?php
// admin/payments.php
session_start();
if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();
function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id  = (int)$_POST['id'];
    if ($act === 'mark_paid') {
        $now = date('Y-m-d H:i:s');
        $db->query("UPDATE payments SET status='paid', paid_at='$now' WHERE id=$id");
        $msg = 'Payment marked as paid.';
    } elseif ($act === 'mark_failed') {
        $db->query("UPDATE payments SET status='failed' WHERE id=$id");
        $msg = 'Payment marked as failed.';
    }
    header("Location: payments.php?msg=" . urlencode($msg)); exit;
}
if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; }

$filterStatus = $_GET['status'] ?? '';
$where = "WHERE 1=1";
if (in_array($filterStatus, ['pending','paid','failed'])) {
    $where .= " AND p.status='$filterStatus'";
}

$payments   = $db->query("SELECT p.*, c.name as company_name FROM payments p LEFT JOIN companies c ON p.company_id=c.id $where ORDER BY p.created_at DESC");
$totalPaid  = $db->query("SELECT SUM(amount) as v FROM payments WHERE status='paid'")->fetch_assoc()['v'] ?? 0;
$cntPending = $db->query("SELECT COUNT(*) as c FROM payments WHERE status='pending'")->fetch_assoc()['c'];
$cntFailed  = $db->query("SELECT COUNT(*) as c FROM payments WHERE status='failed'")->fetch_assoc()['c'];
$cntAll     = $db->query("SELECT COUNT(*) as c FROM payments")->fetch_assoc()['c'];

$cycleLabel  = ['monthly'=>'Monthly','halfyearly'=>'6-Monthly','yearly'=>'Yearly'];
$statusBadge = ['paid'=>'badge-customer','pending'=>'badge-pending','failed'=>'badge-lost'];

$pageTitle = 'Payments';
include '../inc/admin_header.php';
?>

<div class="page-header"><h1>&#128176; Payments</h1></div>

<?php if ($msg): ?>
<div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
    <div class="stat-card"><div class="ic ic-green">&#128178;</div><div><div class="num">&#8377;<?= number_format($totalPaid) ?></div><div class="lbl">Total Revenue</div></div></div>
    <div class="stat-card"><div class="ic ic-purple">&#128202;</div><div><div class="num"><?= $cntAll ?></div><div class="lbl">Transactions</div></div></div>
    <div class="stat-card"><div class="ic ic-orange">&#9203;</div><div><div class="num"><?= $cntPending ?></div><div class="lbl">Pending</div></div></div>
    <div class="stat-card"><div class="ic ic-pink">&#10060;</div><div><div class="num"><?= $cntFailed ?></div><div class="lbl">Failed</div></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h2>All Transactions</h2>
        <div style="display:flex;gap:8px">
            <?php foreach([''=>'All','paid'=>'Paid','pending'=>'Pending','failed'=>'Failed'] as $v=>$l): ?>
            <a href="payments.php?status=<?= $v ?>"
               class="btn btn-sm <?= $filterStatus===$v ? 'btn-primary' : 'btn-edit' ?>"><?= $l ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Company</th><th>Plan</th><th>Billing</th><th>Amount</th><th>Card</th><th>Status</th><th>Date</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php $n=0; while($row=$payments->fetch_assoc()): $n++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td style="font-weight:600;color:#fff"><?= h($row['company_name']??'—') ?></td>
                <td><span class="badge badge-<?= $row['plan'] ?>"><?= ucfirst($row['plan']) ?></span></td>
                <td style="font-size:.82rem"><?= h($cycleLabel[$row['billing_cycle']]??'—') ?></td>
                <td style="font-weight:700;color:#fff">&#8377;<?= number_format($row['amount'],2) ?></td>
                <td style="font-size:.8rem;color:var(--muted)">
                    <?= $row['card_holder'] ? h($row['card_holder']).'<br>' : '' ?>
                    &bull;&bull;&bull;&bull; <?= h($row['card_last4']) ?>
                </td>
                <td><span class="badge <?= $statusBadge[$row['status']]??'badge-lead' ?>"><?= ucfirst($row['status']) ?></span></td>
                <td style="font-size:.79rem">
                    <?= date('d M Y', strtotime($row['created_at'])) ?>
                    <?php if($row['paid_at']): ?>
                    <br><span style="color:var(--muted)">Paid <?= date('d M Y', strtotime($row['paid_at'])) ?></span>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap">
                    <?php if($row['status']==='pending'): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="mark_paid">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-success btn-sm">&#9989; Paid</button>
                    </form>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="mark_failed">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">&#10060; Failed</button>
                    </form>
                    <?php else: ?><span style="color:var(--muted);font-size:.78rem">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; if($n===0): ?>
            <tr><td colspan="9"><div class="empty-state"><div class="em-icon">&#128176;</div><p>No payments found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../inc/footer.php'; ?>
