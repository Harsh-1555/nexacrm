<?php
// ============================================================
//  leads.php — PIPELINE STAGE 1
//  Sales execs: add leads with full contact details,
//              update stage/notes on their own leads.
//  Manager:    view all leads, reassign, convert to contact.
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';
require_once 'class/Leads.php';

$database = new Database();
$db       = $database->getConnection();
$user     = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

$leadsObj = new Leads($db);
$msg = ''; $msgType = 'success';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }

function stageBadge($stage, $isConverted = false) {
    if ($isConverted) return "<span class='badge badge-customer'>Converted</span>";
    $map = ['New'=>'new','Contacted'=>'contacted','Qualified'=>'qualified','Lost'=>'lost'];
    $cls = $map[$stage] ?? 'new';
    return "<span class='badge badge-{$cls}'>{$stage}</span>";
}

// ---- Handle POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    // ADD or EDIT lead (both roles)
    if ($act === 'add' || $act === 'edit') {
        $data = [
            'name'        => trim($_POST['name']        ?? ''),
            'email'       => trim($_POST['email']       ?? ''),
            'phone'       => trim($_POST['phone']       ?? ''),
            'company'     => trim($_POST['company']     ?? ''),
            'source'      => $_POST['source']            ?? 'Other',
            'stage'       => $_POST['stage']             ?? 'New',
            'notes'       => trim($_POST['notes']       ?? ''),
            'assigned_to' => (int)($_POST['assigned_to'] ?? $_SESSION['userid']),
        ];

        if (!$data['name']) {
            $msg = 'Lead name is required.'; $msgType = 'error';
        } elseif (!$data['email'] && !$data['phone']) {
            $msg = 'At least one contact method (email or phone) is required.';
            $msgType = 'error';
        } else {
            if ($act === 'add') {
                $leadsObj->insert($data);
                $msg = 'Lead added successfully!';
            } else {
                $leadsObj->update((int)$_POST['id'], $data);
                $msg = 'Lead updated!';
            }
            header("Location: leads.php?msg=" . urlencode($msg)); exit;
        }
    }

    // DELETE — manager only (class also enforces this)
    if ($act === 'delete') {
        if ($_SESSION['role'] !== 'manager') {
            $msg = 'Permission denied.'; $msgType = 'error';
        } else {
            $leadsObj->delete((int)$_POST['id']);
            header("Location: leads.php?msg=" . urlencode('Lead deleted.') . "&type=info"); exit;
        }
    }

    // CONVERT — manager only
    if ($act === 'convert') {
        if ($_SESSION['role'] !== 'manager') {
            $msg = 'Only managers can convert leads.'; $msgType = 'error';
        } else {
            $newContactId = $leadsObj->convertToContact((int)$_POST['id']);
            if ($newContactId) {
                header("Location: contact.php?msg=" . urlencode('Lead converted to Contact successfully!') . "&highlight=" . $newContactId); exit;
            } else {
                $msg = 'Could not convert. Lead may already be converted.'; $msgType = 'error';
            }
        }
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }

$editRow   = isset($_GET['edit']) ? $leadsObj->getById((int)$_GET['edit']) : null;
$search    = trim($_GET['search'] ?? '');
$leads     = $leadsObj->getAll($search);
$salesReps = $user->salesRepDropdown();
$stages    = ['New','Contacted','Qualified','Lost'];
$sources   = ['Website','Referral','Cold Call','Social Media','Email Campaign','Other'];

$pageTitle = 'Leads';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#127919; Leads</h1>
    <span style="color:var(--muted);font-size:.85rem;">
        Pipeline Stage 1 — Add prospects and track outreach
    </span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- ===== ADD / EDIT FORM ===== -->
<div class="card">
    <div class="card-head">
        <h2><?= $editRow ? '&#9998; Edit Lead' : '&#43; Add New Lead' ?></h2>
        <?php if (!$editRow): ?>
        <span style="color:var(--muted);font-size:.8rem;">
            Fill in contact details so you can reach the lead directly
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
                <!-- Contact Details Section -->
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" required placeholder="e.g. David Smith"
                           value="<?= h($editRow['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="e.g. david@company.com"
                           value="<?= h($editRow['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" placeholder="e.g. 9876543210"
                           value="<?= h($editRow['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Company / Organisation</label>
                    <input type="text" name="company" placeholder="e.g. ABC Corp"
                           value="<?= h($editRow['company'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Lead Source</label>
                    <select name="source">
                        <?php foreach ($sources as $src): ?>
                        <option value="<?= $src ?>"
                            <?= ($editRow['source'] ?? 'Other') === $src ? 'selected' : '' ?>>
                            <?= $src ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stage</label>
                    <select name="stage">
                        <?php foreach ($stages as $s): ?>
                        <option value="<?= $s ?>"
                            <?= ($editRow['stage'] ?? 'New') === $s ? 'selected' : '' ?>>
                            <?= $s ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($_SESSION['role'] === 'manager'): ?>
                <div class="form-group">
                    <label>Assign To Sales Rep</label>
                    <select name="assigned_to">
                        <?php
                        $repsArr = [];
                        while ($rep = $salesReps->fetch_assoc()) $repsArr[] = $rep;
                        foreach ($repsArr as $rep):
                        ?>
                        <option value="<?= $rep['id'] ?>"
                            <?= ($editRow['assigned_to'] ?? '') == $rep['id'] ? 'selected' : '' ?>>
                            <?= h($rep['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                <!-- Sales exec: lead is auto-assigned to themselves -->
                <input type="hidden" name="assigned_to" value="<?= (int)$_SESSION['userid'] ?>">
                <?php endif; ?>

                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Any relevant details about this lead..."><?= h($editRow['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $editRow ? '&#9998; Update Lead' : '&#43; Add Lead' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="leads.php" class="btn btn-edit">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ===== LEADS TABLE ===== -->
<div class="card">
    <div class="card-head">
        <h2><?= $_SESSION['role'] === 'manager' ? 'All Leads' : 'My Leads' ?></h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $leads->num_rows ?> record(s)</span>
    </div>
    <div class="card-body" style="padding-bottom:0">
        <form method="GET" class="search-bar">
            <input type="text" name="search" value="<?= h($search) ?>"
                   placeholder="Search by name, company, email, phone...">
            <button type="submit" class="btn btn-primary btn-sm">&#128269; Search</button>
            <?php if ($search): ?>
            <a href="leads.php" class="btn btn-edit btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Company</th>
                    <th>Source</th>
                    <th>Stage</th>
                    <?php if ($_SESSION['role'] === 'manager'): ?>
                    <th>Assigned To</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $leads->fetch_assoc()): $count++; ?>
            <tr <?= $row['is_converted'] ? 'style="opacity:.65"' : '' ?>>
                <td><?= $row['id'] ?></td>
                <td><strong><?= h($row['name']) ?></strong></td>
                <td>
                    <?php if ($row['email']): ?>
                    <a href="mailto:<?= h($row['email']) ?>" style="color:var(--primary)">
                        <?= h($row['email']) ?>
                    </a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <?php if ($row['phone']): ?>
                    <a href="tel:<?= h($row['phone']) ?>" style="color:var(--primary)">
                        <?= h($row['phone']) ?>
                    </a>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td><?= h($row['company'] ?: '—') ?></td>
                <td><?= h($row['source']) ?></td>
                <td><?= stageBadge($row['stage'], $row['is_converted']) ?></td>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <?php endif; ?>
                <td style="white-space:nowrap">
                    <?php if (!$row['is_converted']): ?>
                    <a href="leads.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">
                        &#9998; Edit
                    </a>

                    <?php if ($_SESSION['role'] === 'manager'): ?>
                    <!-- CONVERT: manager-only action -->
                    <form method="POST" style="display:inline"
                          onsubmit="return confirm('Convert this lead into a Contact? The lead record will be preserved.')">
                        <input type="hidden" name="action" value="convert">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-primary btn-sm">
                            &#8594; Convert
                        </button>
                    </form>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this lead?')">
                            &#128465; Del
                        </button>
                    </form>
                    <?php endif; ?>

                    <?php else: ?>
                    <!-- Already converted — show link to contact -->
                    <a href="contact.php" class="btn btn-edit btn-sm" style="opacity:.7">
                        &#128101; View Contact
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; if ($count === 0): ?>
            <tr>
                <td colspan="9">
                    <div class="empty-state">
                        <div class="em-icon">&#127919;</div>
                        <p>
                            <?= $_SESSION['role'] === 'sales'
                                ? 'No leads assigned to you yet. Use the form above to add your first lead.'
                                : 'No leads yet. Sales reps can add leads, or add one above.' ?>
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
