<?php
// ============================================================
//  admin/companies.php  — manage all tenant companies
// ============================================================
session_start();

if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$prices = [
    'starter'    => ['monthly' => 19,  'halfyearly' => 99,  'yearly' => 179],
    'pro'        => ['monthly' => 49,  'halfyearly' => 259, 'yearly' => 469],
    'enterprise' => ['monthly' => 99,  'halfyearly' => 519, 'yearly' => 939],
];

function calcEndDate(string $cycle): string {
    $d = new DateTime();
    if ($cycle === 'monthly')        $d->modify('+1 month');
    elseif ($cycle === 'halfyearly') $d->modify('+6 months');
    else                             $d->modify('+1 year');
    return $d->format('Y-m-d');
}

$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add') {
        $name      = trim($_POST['name']         ?? '');
        $email     = trim($_POST['email']        ?? '');
        $phone     = trim($_POST['phone']        ?? '');
        $plan      = $_POST['plan']              ?? 'starter';
        $billing   = $_POST['billing_cycle']     ?? 'monthly';
        $mgr_name  = trim($_POST['mgr_name']     ?? '');
        $mgr_email = trim($_POST['mgr_email']    ?? '');
        $mgr_pass  = trim($_POST['mgr_password'] ?? '');

        if (!in_array($plan,    ['starter','pro','enterprise']))    $plan    = 'starter';
        if (!in_array($billing, ['monthly','halfyearly','yearly']))  $billing = 'monthly';

        if (!$name || !$email || !$mgr_name || !$mgr_email || !$mgr_pass) {
            $msg = 'All fields including the first manager details are required.';
            $msgType = 'error';
        } else {
            $price     = $prices[$plan][$billing];
            $startDate = date('Y-m-d');
            $endDate   = calcEndDate($billing);

            $stmt = $db->prepare(
                "INSERT INTO companies (name,email,phone,plan,billing_cycle,price_paid,subscription_start,subscription_end,status)
                 VALUES (?,?,?,?,?,?,?,?,1)"
            );
            $stmt->bind_param("sssssdss", $name, $email, $phone, $plan, $billing, $price, $startDate, $endDate);
            $stmt->execute();
            $cid = $db->insert_id;

            $hash = md5($mgr_pass);
            $stmt2 = $db->prepare(
                "INSERT INTO crm_users (company_id,name,email,password,role,status) VALUES (?,?,?,?,'manager',1)"
            );
            $stmt2->bind_param("isss", $cid, $mgr_name, $mgr_email, $hash);
            $stmt2->execute();

            $msg = "Company '{$name}' created on " . ucfirst($plan) . " / " . ucfirst($billing) . " plan.";
            header("Location: companies.php?msg=" . urlencode($msg)); exit;
        }
    }

    if ($act === 'edit') {
        $id    = (int)$_POST['id'];
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $plan  = $_POST['plan']       ?? 'starter';
        if (!in_array($plan, ['starter','pro','enterprise'])) $plan = 'starter';

        if (!$name || !$email) {
            $msg = 'Name and email are required.'; $msgType = 'error';
        } else {
            $stmt = $db->prepare("UPDATE companies SET name=?,email=?,phone=?,plan=? WHERE id=?");
            $stmt->bind_param("ssssi", $name, $email, $phone, $plan, $id);
            $stmt->execute();
            $msg = 'Company updated.';
            header("Location: companies.php?msg=" . urlencode($msg)); exit;
        }
    }

    if ($act === 'toggle') {
        $id = (int)$_POST['id'];
        $db->query("UPDATE companies SET status = 1-status WHERE id=$id");
        header("Location: companies.php?msg=" . urlencode('Company status toggled.') . "&type=info"); exit;
    }

    if ($act === 'delete') {
        $id = (int)$_POST['id'];
        $db->query("DELETE FROM companies WHERE id=$id");
        header("Location: companies.php?msg=" . urlencode('Company deleted.') . "&type=info"); exit;
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }

$editRow = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $editRow = $db->query("SELECT * FROM companies WHERE id=$id")->fetch_assoc();
}

$companies = $db->query(
    "SELECT c.*,
        (SELECT COUNT(*) FROM crm_users u    WHERE u.company_id=c.id)  as user_count,
        (SELECT COUNT(*) FROM crm_contact co WHERE co.company_id=c.id) as contact_count
     FROM companies c ORDER BY c.id DESC"
);

$cycleLabel = ['monthly' => 'Monthly', 'halfyearly' => '6-Monthly', 'yearly' => 'Yearly'];

$pageTitle = 'Companies';
include '../inc/admin_header.php';
?>

<div class="page-header"><h1>&#127970; Companies (Tenants)</h1></div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- ADD / EDIT FORM -->
<div class="card">
    <div class="card-head">
        <h2><?= $editRow ? '&#9998; Edit Company' : '&#43; Add New Company' ?></h2>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
            <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Company Name *</label>
                    <input type="text" name="name" required value="<?= h($editRow['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Company Email *</label>
                    <input type="email" name="email" required value="<?= h($editRow['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" value="<?= h($editRow['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Plan</label>
                    <select name="plan">
                        <?php foreach(['starter','pro','enterprise'] as $p): ?>
                        <option value="<?= $p ?>" <?= ($editRow['plan'] ?? 'starter')===$p ? 'selected' : '' ?>>
                            <?= ucfirst($p) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!$editRow): ?>
                <div class="form-group">
                    <label>Billing Cycle</label>
                    <select name="billing_cycle">
                        <option value="monthly">Monthly</option>
                        <option value="halfyearly">Every 6 Months</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>

                <div class="form-group full" style="margin-top:6px;padding-top:16px;border-top:1px solid var(--border)">
                    <label style="color:#a78bfa;font-size:.8rem">&#128100; FIRST MANAGER ACCOUNT</label>
                </div>
                <div class="form-group">
                    <label>Manager Name *</label>
                    <input type="text" name="mgr_name" required placeholder="e.g. Jane Smith">
                </div>
                <div class="form-group">
                    <label>Manager Email *</label>
                    <input type="email" name="mgr_email" required placeholder="jane@company.com">
                </div>
                <div class="form-group">
                    <label>Manager Password *</label>
                    <input type="password" name="mgr_password" required placeholder="Set a password">
                </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $editRow ? '&#9998; Update Company' : '&#43; Create Company' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="companies.php" class="btn btn-edit">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- COMPANIES TABLE -->
<div class="card">
    <div class="card-head"><h2>All Registered Companies</h2></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Company</th>
                    <th>Plan</th>
                    <th>Billing</th>
                    <th>Subscription Ends</th>
                    <th>Users</th>
                    <th>Contacts</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $companies->fetch_assoc()): $count++;
                $expired = !empty($row['subscription_end']) && $row['subscription_end'] < date('Y-m-d');
            ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td>
                    <div style="font-weight:600;color:#fff"><?= h($row['name']) ?></div>
                    <div style="font-size:.75rem;color:var(--muted)"><?= h($row['email']) ?></div>
                </td>
                <td><span class="badge badge-<?= $row['plan'] ?>"><?= ucfirst($row['plan']) ?></span></td>
                <td style="font-size:.82rem"><?= h($cycleLabel[$row['billing_cycle']] ?? '—') ?></td>
                <td style="font-size:.82rem;<?= $expired ? 'color:#fca5a5;font-weight:600' : 'color:#6ee7b7' ?>">
                    <?= $row['subscription_end'] ? date('d M Y', strtotime($row['subscription_end'])) : '—' ?>
                    <?= $expired ? ' &#9888;' : '' ?>
                </td>
                <td><?= $row['user_count'] ?></td>
                <td><?= $row['contact_count'] ?></td>
                <td>
                    <?= $row['status']
                        ? '<span class="badge badge-active-co">Active</span>'
                        : '<span class="badge badge-suspended">Suspended</span>' ?>
                </td>
                <td style="font-size:.8rem"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                <td style="white-space:nowrap">
                    <a href="companies.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">&#9998; Edit</a>

                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= $row['status'] ? 'btn-danger' : 'btn-success' ?>">
                            <?= $row['status'] ? '&#128274; Suspend' : '&#9989; Activate' ?>
                        </button>
                    </form>

                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('WARNING: Deletes company AND all its users, contacts, tasks, leads and deals. Continue?')">
                            &#128465;
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($count === 0): ?>
            <tr><td colspan="10"><div class="empty-state"><div class="em-icon">&#127970;</div><p>No companies yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../inc/footer.php'; ?>
