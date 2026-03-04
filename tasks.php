<?php
// ============================================================
//  tasks.php – Tasks CRUD (no JavaScript)
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';
require_once 'class/Tasks.php';
require_once 'class/Contact.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

$tasksObj   = new Tasks($db);
$contactObj = new Contact($db);
$msg = ''; $msgType = 'success';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
function badge($status) {
    $cls = $status === 'Completed' ? 'completed' : 'pending';
    return "<span class='badge badge-{$cls}'>{$status}</span>";
}

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add' || $act === 'edit') {
        $data = [
            'description' => trim($_POST['description'] ?? ''),
            'due_date'    => $_POST['due_date'] ?? '',
            'status'      => $_POST['status']   ?? 'Pending',
            'contact_id'  => (int)($_POST['contact_id'] ?? 0),
            'sales_rep'   => (int)($_POST['sales_rep'] ?? $_SESSION['userid']),
        ];
        if (!$data['description']) {
            $msg = 'Description is required.'; $msgType = 'error';
        } else {
            if ($act === 'add') {
                $tasksObj->insert($data);
                $msg = 'Task added!';
            } else {
                $tasksObj->update((int)$_POST['id'], $data);
                $msg = 'Task updated!';
            }
            header("Location: tasks.php?msg=" . urlencode($msg));
            exit;
        }
    }

    if ($act === 'delete') {
        $tasksObj->delete((int)$_POST['id']);
        header("Location: tasks.php?msg=" . urlencode('Task deleted.') . "&type=info");
        exit;
    }
}

if (!$msg && isset($_GET['msg'])) {
    $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success';
}

$editRow = null;
if (isset($_GET['edit'])) {
    $editRow = $tasksObj->getById((int)$_GET['edit']);
}

$search  = trim($_GET['search'] ?? '');
$tasks   = $tasksObj->getAll($search);
$contacts = $contactObj->dropdown();
$salesReps = $user->salesRepDropdown();

$pageTitle = 'Tasks';
require_once 'inc/header.php';
?>

<div class="page-header"><h1>&#9745; Tasks</h1></div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- FORM -->
<div class="card">
    <div class="card-head">
        <h2><?= $editRow ? '&#9998; Edit Task' : '&#43; Add New Task' ?></h2>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
            <?php if ($editRow): ?>
            <input type="hidden" name="id" value="<?= $editRow['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group full">
                    <label>Task Description *</label>
                    <textarea name="description" required><?= h($editRow['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date"
                           value="<?= h($editRow['due_date'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <?php foreach (['Pending','Completed'] as $s): ?>
                        <option value="<?= $s ?>"
                            <?= ($editRow['status'] ?? 'Pending') === $s ? 'selected' : '' ?>>
                            <?= $s ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Contact</label>
                    <select name="contact_id">
                        <option value="0">-- No Contact --</option>
                        <?php while ($c = $contacts->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($editRow['contact_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                            <?= h($c['first_name'] . ' ' . $c['last_name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <div class="form-group">
                    <label>Assign to Sales Rep</label>
                    <select name="sales_rep">
                        <?php while ($rep = $salesReps->fetch_assoc()): ?>
                        <option value="<?= $rep['id'] ?>"
                            <?= ($editRow['sales_rep'] ?? $_SESSION['userid']) == $rep['id'] ? 'selected' : '' ?>>
                            <?= h($rep['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $editRow ? '&#9998; Update Task' : '&#43; Add Task' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="tasks.php" class="btn btn-edit">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- TABLE -->
<div class="card">
    <div class="card-head">
        <h2>All Tasks</h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $tasks->num_rows ?> record(s)</span>
    </div>
    <div class="card-body" style="padding-bottom:0">
        <form method="GET" class="search-bar">
            <input type="text" name="search" value="<?= h($search) ?>"
                   placeholder="Search tasks...">
            <button type="submit" class="btn btn-primary btn-sm">&#128269; Search</button>
            <?php if ($search): ?>
            <a href="tasks.php" class="btn btn-edit btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Description</th><th>Contact</th>
                    <th>Sales Rep</th><th>Due Date</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $tasks->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= h($row['description']) ?></td>
                <td><?= h(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: '—' ?></td>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <td><?= h($row['due_date'] ?: '—') ?></td>
                <td><?= badge($row['status']) ?></td>
                <td style="white-space:nowrap">
                    <a href="tasks.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">&#9998; Edit</a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this task?')">
                            &#128465; Del
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($count === 0): ?>
            <tr><td colspan="7"><div class="empty-state"><div class="em-icon">&#9745;</div><p>No tasks yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
