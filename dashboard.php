<?php
// ============================================================
//  dashboard.php
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';
require_once 'class/Contact.php';
require_once 'class/Tasks.php';
require_once 'class/Leads.php';
require_once 'class/Opportunity.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

if (!$user->loggedIn()) { header("Location: home.php"); exit; }

$contactObj     = new Contact($db);
$tasksObj       = new Tasks($db);
$leadsObj       = new Leads($db);
$opportunityObj = new Opportunity($db);

$totalContacts  = $contactObj->count();
$pendingTasks   = $tasksObj->countPending();
$totalLeads     = $leadsObj->count();
$pipelineValue  = $opportunityObj->totalPipelineValue();
$salesRepCount  = ($_SESSION['role'] === 'manager') ? $user->countSalesReps() : null;
$recentContacts = $contactObj->getAll();
$recentTasks    = $tasksObj->getAll();

$pageTitle = 'Dashboard';
require_once 'inc/header.php';

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES); }
function badge($status) {
    $map = [
        'Lead'=>'lead','Proposal'=>'proposal','Customer'=>'customer','Archive'=>'archive',
        'Pending'=>'pending','Completed'=>'completed',
        'New'=>'new','Contacted'=>'contacted','Qualified'=>'qualified','Lost'=>'lost',
        'Prospecting'=>'prospecting','Proposal Sent'=>'proposalsent',
        'Negotiation'=>'negotiation','Won'=>'won',
    ];
    $cls = $map[$status] ?? 'lead';
    return "<span class='badge badge-{$cls}'>{$status}</span>";
}
?>

<div class="page-header">
    <h1>&#9783; Dashboard</h1>
    <span style="color:var(--muted);font-size:.85rem;">Welcome back, <?= h($_SESSION['name']) ?></span>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="ic ic-purple">&#128101;</div>
        <div><div class="num"><?= $totalContacts ?></div><div class="lbl">Contacts</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-orange">&#9745;</div>
        <div><div class="num"><?= $pendingTasks ?></div><div class="lbl">Pending Tasks</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-blue">&#127919;</div>
        <div><div class="num"><?= $totalLeads ?></div><div class="lbl">Open Leads</div></div>
    </div>
    <div class="stat-card">
        <div class="ic ic-green">&#128178;</div>
        <div><div class="num">&#8377;<?= number_format($pipelineValue) ?></div><div class="lbl">Pipeline Value</div></div>
    </div>
    <?php if ($salesRepCount !== null): ?>
    <div class="stat-card">
        <div class="ic ic-pink">&#128100;</div>
        <div><div class="num"><?= $salesRepCount ?></div><div class="lbl">Sales People</div></div>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head">
        <h2>&#128101; Recent Contacts</h2>
        <a href="contact.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Name</th><th>Company</th><th>Industry</th><th>Budget</th><th>Status</th><th>Sales Rep</th></tr>
            </thead>
            <tbody>
            <?php $count=0; while($row=$recentContacts->fetch_assoc()): if(++$count>5) break; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= h($row['first_name'].' '.$row['last_name']) ?></td>
                <td><?= h($row['company']) ?></td>
                <td><?= h($row['industry']) ?></td>
                <td>&#8377;<?= number_format($row['budget']) ?></td>
                <td><?= badge($row['status']) ?></td>
                <td><?= h($row['rep_name'] ?? '—') ?></td>
            </tr>
            <?php endwhile; if($count===0): ?>
            <tr><td colspan="7"><div class="empty-state"><div class="em-icon">&#128101;</div><p>No contacts yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <h2>&#9745; Recent Tasks</h2>
        <a href="tasks.php" class="btn btn-primary btn-sm">View All</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>#</th><th>Description</th><th>Contact</th><th>Due Date</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php $count=0; while($row=$recentTasks->fetch_assoc()): if(++$count>5) break; ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= h($row['description']) ?></td>
                <td><?= h($row['first_name'].' '.$row['last_name']) ?></td>
                <td><?= h($row['due_date']) ?></td>
                <td><?= badge($row['status']) ?></td>
            </tr>
            <?php endwhile; if($count===0): ?>
            <tr><td colspan="5"><div class="empty-state"><div class="em-icon">&#9745;</div><p>No tasks yet.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'inc/footer.php'; ?>
