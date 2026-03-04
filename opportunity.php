<?php
// ============================================================
//  opportunity.php — PIPELINE STAGE 3
//  Deals linked to Contacts.
//  Stages: Proposal → Negotiation → Won / Lost
//  Both manager and sales exec can create/manage opportunities
//  on their assigned contacts.
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';
require_once 'class/Opportunity.php';
require_once 'class/Contact.php';

$database   = new Database();
$db         = $database->getConnection();
$user       = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

$oppObj     = new Opportunity($db);
$contactObj = new Contact($db);
$msg = ''; $msgType = 'success';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
function badge($stage) {
    $map = [
        'Proposal'    => 'proposalsent',
        'Negotiation' => 'negotiation',
        'Won'         => 'won',
        'Lost'        => 'lost',
    ];
    $cls = $map[$stage] ?? 'proposalsent';
    return "<span class='badge badge-{$cls}'>{$stage}</span>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';

    if ($act === 'add' || $act === 'edit') {
        $data = [
            'contact_id'  => (int)($_POST['contact_id'] ?? 0),
            'title'       => trim($_POST['title']       ?? ''),
            'value'       => (float)($_POST['value']    ?? 0),
            'stage'       => $_POST['stage']             ?? 'Proposal',
            'close_date'  => $_POST['close_date']        ?? '',
            'assigned_to' => (int)($_POST['assigned_to'] ?? $_SESSION['userid']),
            'notes'       => trim($_POST['notes']        ?? ''),
        ];
        if (!$data['title']) {
            $msg = 'Deal title is required.'; $msgType = 'error';
        } else {
            if ($act === 'add') { $oppObj->insert($data); $msg = 'Opportunity added!'; }
            else { $oppObj->update((int)$_POST['id'], $data); $msg = 'Opportunity updated!'; }
            header("Location: opportunity.php?msg=" . urlencode($msg)); exit;
        }
    }
    if ($act === 'delete') {
        $oppObj->delete((int)$_POST['id']);
        header("Location: opportunity.php?msg=" . urlencode('Opportunity deleted.') . "&type=info"); exit;
    }
}

if (!$msg && isset($_GET['msg'])) { $msg = $_GET['msg']; $msgType = $_GET['type'] ?? 'success'; }

$editRow  = isset($_GET['edit']) ? $oppObj->getById((int)$_GET['edit']) : null;
$search   = trim($_GET['search'] ?? '');
$opps     = $oppObj->getAll($search);
$contacts = $contactObj->dropdown(); // scoped to role automatically
$salesReps = $user->salesRepDropdown();
$stages   = ['Proposal','Negotiation','Won','Lost'];

$pageTitle = 'Opportunities';
require_once 'inc/header.php';
?>

<div class="page-header">
    <h1>&#128200; Opportunities</h1>
    <span style="color:var(--muted);font-size:.85rem;">
        Pipeline Stage 3 — Active deals &rarr; Proposal &rarr; Negotiation &rarr; Won / Lost
    </span>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= h($msg) ?></div>
<?php endif; ?>

<!-- ===== PIPELINE VALUE SUMMARY ===== -->
<div class="stats-grid" style="margin-bottom:1.5rem">
    <?php
    $wonCount = $oppObj->countWon();
    $pipeVal  = $oppObj->totalPipelineValue();
    ?>
    <div class="stat-card">
        <div class="ic ic-blue">&#128200;</div>
        <div>
            <div class="num">&#8377;<?= number_format($pipeVal) ?></div>
            <div class="lbl">Active Pipeline</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="ic ic-green">&#127942;</div>
        <div>
            <div class="num"><?= $wonCount ?></div>
            <div class="lbl">Deals Won</div>
        </div>
    </div>
</div>

<!-- ===== ADD / EDIT FORM ===== -->
<div class="card">
    <div class="card-head">
        <h2><?= $editRow ? '&#9998; Edit Opportunity' : '&#43; Add Opportunity' ?></h2>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
            <?php if ($editRow): ?>
            <input type="hidden" name="id" value="<?= $editRow['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label>Deal Title *</label>
                    <input type="text" name="title" required
                           placeholder="e.g. Annual SaaS Subscription"
                           value="<?= h($editRow['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Contact</label>
                    <select name="contact_id">
                        <option value="0">-- No Contact --</option>
                        <?php while ($c = $contacts->fetch_assoc()): ?>
                        <option value="<?= $c['id'] ?>"
                            <?= ($editRow['contact_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                            <?= h($c['first_name'] . ' ' . $c['last_name'])
                                . ($c['company'] ? ' (' . h($c['company']) . ')' : '') ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Deal Value (&#8377;)</label>
                    <input type="number" name="value" min="0" step="0.01"
                           value="<?= h($editRow['value'] ?? '0') ?>">
                </div>
                <div class="form-group">
                    <label>Stage</label>
                    <select name="stage">
                        <?php foreach ($stages as $s): ?>
                        <option value="<?= $s ?>"
                            <?= ($editRow['stage'] ?? 'Proposal') === $s ? 'selected' : '' ?>>
                            <?= $s ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Expected Close Date</label>
                    <input type="date" name="close_date"
                           value="<?= h($editRow['close_date'] ?? '') ?>">
                </div>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <div class="form-group">
                    <label>Assigned To</label>
                    <select name="assigned_to">
                        <?php while ($rep = $salesReps->fetch_assoc()): ?>
                        <option value="<?= $rep['id'] ?>"
                            <?= ($editRow['assigned_to'] ?? $_SESSION['userid']) == $rep['id'] ? 'selected' : '' ?>>
                            <?= h($rep['name']) ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <?php else: ?>
                <input type="hidden" name="assigned_to" value="<?= (int)$_SESSION['userid'] ?>">
                <?php endif; ?>
                <div class="form-group full">
                    <label>Notes</label>
                    <textarea name="notes"
                              placeholder="Key details, objections, next steps..."><?= h($editRow['notes'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $editRow ? '&#9998; Update' : '&#43; Add Opportunity' ?>
                </button>
                <?php if ($editRow): ?>
                <a href="opportunity.php" class="btn btn-edit">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ===== OPPORTUNITIES TABLE ===== -->
<div class="card">
    <div class="card-head">
        <h2><?= $_SESSION['role'] === 'manager' ? 'All Opportunities' : 'My Opportunities' ?></h2>
        <span style="color:var(--muted);font-size:.8rem;"><?= $opps->num_rows ?> record(s)</span>
    </div>
    <div class="card-body" style="padding-bottom:0">
        <form method="GET" class="search-bar">
            <input type="text" name="search" value="<?= h($search) ?>"
                   placeholder="Search by deal title or company...">
            <button type="submit" class="btn btn-primary btn-sm">&#128269; Search</button>
            <?php if ($search): ?>
            <a href="opportunity.php" class="btn btn-edit btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Deal</th>
                    <th>Contact</th>
                    <th>Value</th>
                    <th>Stage</th>
                    <th>Close Date</th>
                    <?php if ($_SESSION['role'] === 'manager'): ?>
                    <th>Assigned To</th>
                    <?php endif; ?>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $count = 0; while ($row = $opps->fetch_assoc()): $count++; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td>
                    <strong><?= h($row['title']) ?></strong>
                    <?php if ($row['notes']): ?>
                    <br><small style="color:var(--muted)"><?= h(mb_substr($row['notes'],0,60)) ?>…</small>
                    <?php endif; ?>
                </td>
                <td>
                    <?= h(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: '—' ?>
                    <?php if ($row['company'] ?? ''): ?>
                    <br><small style="color:var(--muted)"><?= h($row['company']) ?></small>
                    <?php endif; ?>
                </td>
                <td><strong>&#8377;<?= number_format($row['value'], 0) ?></strong></td>
                <td><?= badge($row['stage']) ?></td>
                <td><?= $row['close_date'] ? h($row['close_date']) : '—' ?></td>
                <?php if ($_SESSION['role'] === 'manager'): ?>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
                <?php endif; ?>
                <td style="white-space:nowrap">
                    <a href="opportunity.php?edit=<?= $row['id'] ?>" class="btn btn-edit btn-sm">
                        &#9998; Edit
                    </a>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id"     value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm"
                                onclick="return confirm('Delete this opportunity?')">
                            &#128465; Del
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; if ($count === 0): ?>
            <tr>
                <td colspan="8">
                    <div class="empty-state">
                        <div class="em-icon">&#128200;</div>
                        <p>No opportunities yet. Add one above once a contact is ready for a proposal.</p>
                    </div>
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
