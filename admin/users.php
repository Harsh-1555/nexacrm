<?php
// ============================================================
//  admin/users.php  (NEW – view all CRM users across tenants)
// ============================================================
session_start();

if (empty($_SESSION['admin_id'])) { header("Location: login.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

$msg = ''; $msgType = 'success';

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // Add user to a specific company
    if ($act === 'add') {
        $company_id = (int)$_POST['company_id'];
        $name       = trim($_POST['name']     ?? '');
        $email      = trim($_POST['email']    ?? '');
        $password   = trim($_POST['password'] ?? '');
        $role       = $_POST['role'] ?? 'sales';

        if (!$company_id || !$name || !$email || !$password) {
            $msg = 'All fields are required.'; $msgType = 'error';
        } else {
            $hash = md5($password);
            $stmt = $db->prepare(
                "INSERT INTO crm_users (company_id,name,email,password,role,status) VALUES (?,?,?,?,?,1)"
            );
            $stmt->bind_param("issss", $company_id, $name, $email, $hash, $role);
            $stmt->execute();
            $msg = 'User added.';
            header("Location: users.php?msg=" . urlencode($msg)); exit;
        }
    }

    // Delete user
    if ($act === 'delete') {
        $id = (int)$_POST['id'];
        $db->query("DELETE FROM crm_users WHERE id=$id");
        header("Location: users.php?msg=" . urlencode('User deleted.') . "&type=info"); exit;
    }

    // Toggle user status
    if ($act === 'toggle') {
        $id = (int)$_POST['id'];
        $db->query("UPDATE crm_users SET status = 1-status WHERE id=$id");
        header("Location: users.php?msg=" . urlencode('User status updated.') . "&type=info"); exit;
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }

// Filter by company
$filterCompany = (int)($_GET['company'] ?? 0);
$where = $filterCompany ? "WHERE u.company_id=$filterCompany" : "WHERE 1=1";

$search = trim($_GET['search'] ?? '');
if ($search) {
    $s = $db->real_escape_string($search);
    $where .= " AND (u.name LIKE '%$s%' OR u.email LIKE '%$s%')";
}

$users = $db->query(
    "SELECT u.*, c.name as company_name
     FROM crm_users u
     LEFT JOIN companies c ON u.company_id = c.id
     $where ORDER BY u.company_id ASC, u.role ASC, u.name ASC"
);

// For company dropdown filter
$allCompanies = $db->query("SELECT id,name FROM companies ORDER BY name");

$pageTitle = 'All Users';
include '../inc/admin_header.php';
?>

<div class="page-header"><h1>&#128101; All CRM Users</h1></div>

<?php if ($msg): ?><div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div><?php endif; ?>

<!-- ADD USER FORM -->
<div class="card">
    <div class="card-head"><h2>&#43; Add User to a Company</h2></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Company *</label>
                    <select name="company_id" required>
                        <option value="">-- Select Company --</option>
                        <?php
                        $co = $db->query("SELECT id,name FROM companies ORDER BY name");
                        while($c = $co->fetch_assoc()):
                        ?>
                        <option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role">
                        <option value="sales">Sales Executive</option>
                        <option value="manager">Sales Manager</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">&#43; Add User</button>
            </div>
        </form>
    </div>
</div>

<!-- FILTER + TABLE -->
<div class="card">
    <div class="card-head">
        <h2>All Users</h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $users->num_rows ?> record(s)</span>
    </div>
    <div class="card-body" style="padding-bottom:0">
        <form method="GET" class="search-bar">
            <input type="text" name="search" value="<?= h($search) ?>" placeholder="Search name or email...">
            <select name="company" style="background:var(--bg2);border:1.5px solid var(--border);color:var(--text);border-radius:8px;padding:8px 12px;font-family:inherit;font-size:.875rem">
                <option value="0">All Companies</option>
                <?php while($c = $allCompanies->fetch_assoc()): ?>
                <option value="<?= $c['id'] ?>" <?= $filterCompany==$c['id']?'selected':'' ?>><?= h($c['name']) ?></option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">&#128269; Filter</button>
            <?php if ($search || $filterCompany): ?>
            <a href="users.php" class="btn btn-edit btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Name</th><th>Email</th><th>Role</th>
                    <th>Company</th><th>Status</th><th>Joined</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count=0; while($row=$users->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td style="font-weight:600;color:#fff"><?= h($row['name']) ?></td>
                <td><?= h($row['email']) ?></td>
                <td>
                    <?php if($row['role']==='manager'): ?>
                    <span class="badge badge-pro">Manager</span>
                    <?php else: ?>
                    <span class="badge badge-lead">Sales</span>
                    <?php endif; ?>
                </td>
                <td><?= h($row['company_name'] ?? '—') ?></td>
                <td>
                    <?php if($row['status']): ?>
                    <span class="badge badge-active-co">Active</span>
                    <?php else: ?>
                    <span class="badge badge-suspended">Inactive</span>
                    <?php endif; ?>
                </td>
                <td><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                <td style="white-space:nowrap">
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= $row['status'] ? 'btn-danger' : 'btn-success' ?>">
                            <?= $row['status'] ? '&#128274; Disable' : '&#9989; Enable' ?>
                        </button>
                    </form>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this user?')">
                            &#128465; Delete
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if($count===0): ?>
            <tr><td colspan="8"><div class="empty-state"><div class="em-icon">&#128101;</div><p>No users found.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../inc/footer.php'; ?>
