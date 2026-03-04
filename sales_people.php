<?php
// ============================================================
//  sales_people.php – Manage Sales Reps (Manager only)
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

if (!$user->loggedIn() || $_SESSION['role'] !== 'manager') {
    header("Location: dashboard.php");
    exit;
}

$msg = ''; $msgType = 'success';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add') {
        $user->new_name     = trim($_POST['name']     ?? '');
        $user->new_email    = trim($_POST['email']    ?? '');
        $user->new_password = trim($_POST['password'] ?? '');
        if (!$user->new_name || !$user->new_email || !$user->new_password) {
            $msg = 'All fields are required.'; $msgType = 'error';
        } else {
            $user->addSalesRep();
            $msg = 'Sales rep added!';
            header("Location: sales_people.php?msg=" . urlencode($msg)); exit;
        }
    }

    if ($act === 'edit') {
        $user->user_id      = (int)$_POST['id'];
        $user->new_name     = trim($_POST['name']     ?? '');
        $user->new_email    = trim($_POST['email']    ?? '');
        $user->new_password = trim($_POST['password'] ?? '');
        if (!$user->new_name || !$user->new_email) {
            $msg = 'Name and email are required.'; $msgType = 'error';
        } else {
            $user->updateSalesRep();
            $msg = 'Sales rep updated!';
            header("Location: sales_people.php?msg=" . urlencode($msg)); exit;
        }
    }

    if ($act === 'delete') {
        $user->deleteSalesRep((int)$_POST['id']);
        header("Location: sales_people.php?msg=" . urlencode('Sales rep deleted.') . "&type=info"); exit;
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }

$editRow = null;
if (isset($_GET['edit'])) {
    $editRow = $user->getById((int)$_GET['edit']);
}

$reps = $user->getAllSalesReps();

$pageTitle = 'Sales People';
require_once 'inc/header.php';
?>

<div class="page-header"><h1>&#128100; Sales People</h1></div>

<?php if ($msg): ?><div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div><?php endif; ?>

<!-- FORM -->
<div class="card">
    <div class="card-head"><h2><?= $editRow ? '&#9998; Edit Sales Rep' : '&#43; Add Sales Rep' ?></h2></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
            <?php if ($editRow): ?><input type="hidden" name="id" value="<?= $editRow['id'] ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required value="<?= h($editRow['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required value="<?= h($editRow['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label><?= $editRow ? 'New Password (leave blank to keep)' : 'Password *' ?></label>
                    <input type="password" name="password"
                           <?= !$editRow ? 'required' : '' ?>
                           placeholder="<?= $editRow ? 'Leave blank to keep current' : 'Set a password' ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editRow ? '&#9998; Update Rep' : '&#43; Add Rep' ?></button>
                <?php if ($editRow): ?><a href="sales_people.php" class="btn btn-edit">Cancel</a><?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- TABLE -->
<div class="card">
    <div class="card-head"><h2>All Sales People</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php $count = 0; while ($row = $reps->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= h($row['name']) ?></td>
                <td><?= h($row['email']) ?></td>
                <td><span class="badge badge-lead">Sales</span></td>
                <td>
                    <?php if ($row['status']): ?>
                    <span class="badge badge-customer">Active</span>
                    <?php else: ?>
                    <span class="badge badge-archive">Inactive</span>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap">
                    <a href="sales_people.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">&#9998; Edit</a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Remove this sales rep?')">
                            &#128465; Del
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; if ($count === 0): ?>
            <tr><td colspan="6"><div class="empty-state"><div class="em-icon">&#128100;</div><p>No sales reps yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
