<?php
// ============================================================
//  contact.php — PIPELINE STAGE 2
//  Manager: full CRUD + can see all contacts.
//  Sales exec: VIEW ONLY their assigned contacts (read-only).
//              Can see email & phone to reach clients directly.
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';
require_once 'class/Contact.php';

$database   = new Database();
$db         = $database->getConnection();
$user       = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

$contactObj = new Contact($db);
$msg = ''; $msgType = 'success';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
function badge($status) {
    $map = ['Contact'=>'new','Proposal'=>'proposal','Customer'=>'customer','Archive'=>'archive'];
    $cls = $map[$status] ?? 'new';
    return "<span class='badge badge-{$cls}'>{$status}</span>";
}

// ---- Handle POST — only managers may write ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Gate all write actions at backend
    if ($_SESSION['role'] !== 'manager') {
        $msg = 'Permission denied. Contacts can only be managed by a Sales Manager.';
        $msgType = 'error';
    } else {
        $act = $_POST['action'] ?? '';

        if ($act === 'add' || $act === 'edit') {
            $data = [
                'first_name'  => trim($_POST['first_name']  ?? ''),
                'last_name'   => trim($_POST['last_name']   ?? ''),
                'email'       => trim($_POST['email']       ?? ''),
                'phone'       => trim($_POST['phone']       ?? ''),
                'company'     => trim($_POST['company']     ?? ''),
                'industry'    => trim($_POST['industry']    ?? ''),
                'budget'      => (float)($_POST['budget']   ?? 0),
                'status'      => $_POST['status']            ?? 'Contact',
                'assigned_to' => (int)($_POST['assigned_to'] ?? $_SESSION['userid']),
                'notes'       => trim($_POST['notes']       ?? ''),
            ];
            if (!$data['first_name']) {
                $msg = 'First name is required.'; $msgType = 'error';
            } else {
                if ($act === 'add') {
                    $contactObj->insert($data);
                    $msg = 'Contact added successfully!';
                } else {
                    $contactObj->update((int)$_POST['id'], $data);
                    $msg = 'Contact updated!';
                }
                header("Location: contact.php?msg=" . urlencode($msg)); exit;
            }
        }

        if ($act === 'delete') {
            $contactObj->delete((int)$_POST['id']);
            header("Location: contact.php?msg=" . urlencode('Contact deleted.') . "&type=info"); exit;
        }
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }
$highlight = (int)($_GET['highlight'] ?? 0); // highlight newly converted contact

$editRow = null;
// Only managers can open the edit form
if (isset($_GET['edit']) && $_SESSION['role'] === 'manager') {
    $editRow = $contactObj->getById((int)$_GET['edit']);
}

$search     = trim($_GET['search'] ?? '');
$contacts   = $contactObj->getAll($search);
$salesReps  = $user->salesRepDropdown();

$statusOptions = ['Contact','Proposal','Customer','Archive'];
$pageTitle = 'Contacts';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#128101; Contacts</h1>
    <span style="color:var(--muted);font-size:.85rem;">
        <?php if ($_SESSION['role'] === 'manager'): ?>
        Pipeline Stage 2 — Qualified prospects converted from leads
        <?php else: ?>
        Your assigned contacts — click email or phone to reach them directly
        <?php endif; ?>
    </span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- ===== ADD / EDIT FORM — MANAGER ONLY ===== -->
<?php if ($_SESSION['role'] === 'manager'): ?>
<div class="card">
    <div class="card-head">
        <h2><?= $editRow ? '&#9998; Edit Contact' : '&#43; Add Contact Directly' ?></h2>
        <?php if (!$editRow): ?>
        <span style="color:var(--muted);font-size:.8rem;">
            Tip: Contacts are usually created by converting a Lead via the Leads page
        </span>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
            <?php if ($editRow): ?>
            <input type="hidden" name="id" value="<?= $editRow['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text" name="first_name" required
                           value="<?= h($editRow['first_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name"
                           value="<?= h($editRow['last_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email"
                           value="<?= h($editRow['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone"
                           value="<?= h($editRow['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Company</label>
                    <input type="text" name="company"
                           value="<?= h($editRow['company'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Industry</label>
                    <input type="text" name="industry"
                           value="<?= h($editRow['industry'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Budget (&#8377;)</label>
                    <input type="number" name="budget" min="0" step="0.01"
                           value="<?= h($editRow['budget'] ?? '0') ?>">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status">
                        <?php foreach ($statusOptions as $opt): ?>
                        <option value="<?= $opt ?>"
                            <?= ($editRow['status'] ?? 'Contact') === $opt ? 'selected' : '' ?>>
                            <?= $opt ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assign to Sales Rep</label>
                    <select name="assigned_to">
                        <?php while ($rep = $salesReps->fetch_assoc()): ?>
                        <option value="<?= $rep['id'] ?>"
                            <?= ($editRow['assigned_to'] ?? '') == $rep['id'] ? 'selected' : '' ?>>
                            <?= h($rep['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes"><?= h($editRow['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $editRow ? '&#9998; Update Contact' : '&#43; Add Contact' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="contact.php" class="btn btn-edit">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php else: ?>
<!-- Sales exec sees an info panel instead of form -->
<div class="card" style="border-left:4px solid var(--primary)">
    <div class="card-body" style="padding:1rem 1.25rem">
        <p style="margin:0;color:var(--muted)">
            &#128274; <strong>Contacts are managed by your Sales Manager.</strong>
            When a lead you added is qualified, your manager converts it to a contact
            and assigns it to you. You can then see their details and contact them below.
        </p>
    </div>
</div>
<?php endif; ?>

<!-- ===== CONTACTS TABLE ===== -->
<div class="card">
    <div class="card-head">
        <h2>
            <?= $_SESSION['role'] === 'manager' ? 'All Contacts' : 'My Assigned Contacts' ?>
        </h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $contacts->num_rows ?> record(s)</span>
    </div>
    <div class="card-body" style="padding-bottom:0">
        <form method="GET" class="search-bar">
            <input type="text" name="search" value="<?= h($search) ?>"
                   placeholder="Search by name, company, email...">
            <button type="submit" class="btn btn-primary btn-sm">&#128269; Search</button>
            <?php if ($search): ?>
            <a href="contact.php" class="btn btn-edit btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Company</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Budget</th>
                    <th>Status</th>
                    <?php if ($_SESSION['role'] === 'manager'): ?>
                    <th>Assigned To</th>
                    <th>Origin</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $contacts->fetch_assoc()): $count++; ?>
            <tr <?= ($highlight && $highlight == $row['id']) ? 'style="background:rgba(124,58,237,.08)"' : '' ?>>
                <td><?= $row['id'] ?></td>
                <td><strong><?= h($row['first_name'] . ' ' . $row['last_name']) ?></strong></td>
                <td><?= h($row['company']) ?></td>
                <td>
                    <?php if ($row['email']): ?>
                    <!-- Email is always visible — sales exec can click to email client -->
                    <a href="mailto:<?= h($row['email']) ?>" style="color:var(--primary)">
                        &#9993; <?= h($row['email']) ?>
                    </a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <?php if ($row['phone']): ?>
                    <!-- Phone always visible — sales exec can click to call client -->
                    <a href="tel:<?= h($row['phone']) ?>" style="color:var(--primary)">
                        &#128222; <?= h($row['phone']) ?>
                    </a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>&#8377;<?= number_format($row['budget']) ?></td>
                <td><?= badge($row['status']) ?></td>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <td>
                    <?php if ($row['converted_from_lead_id']): ?>
                    <a href="leads.php" style="color:var(--primary);font-size:.8rem">
                        &#127919; Lead #<?= $row['converted_from_lead_id'] ?>
                    </a>
                    <?php else: ?>
                    <span style="color:var(--muted);font-size:.8rem">Direct</span>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
                <td style="white-space:nowrap">
                    <?php if ($_SESSION['role'] === 'manager'): ?>
                    <a href="contact.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">
                        &#9998; Edit
                    </a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id"     value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this contact?')">
                            &#128465; Del
                        </button>
                    </form>
                    <?php else: ?>
                    <!-- Sales exec: quick email action via CRM mail system -->
                    <a href="mail.php?to_email=<?= urlencode($row['email']) ?>&to_name=<?= urlencode($row['first_name'].' '.$row['last_name']) ?>"
                       class="btn btn-primary btn-sm">
                        &#9993; Email
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; if ($count === 0): ?>
            <tr>
                <td colspan="10">
                    <div class="empty-state">
                        <div class="em-icon">&#128101;</div>
                        <p>
                            <?= $_SESSION['role'] === 'sales'
                                ? 'No contacts assigned to you yet. Your manager will assign contacts when your leads are converted.'
                                : 'No contacts yet. Convert a lead from the Leads page or add one directly above.' ?>
                        </p>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
