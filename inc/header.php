<?php
// inc/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'NEXACRM') ?> | NEXACRM</title>
<link rel="stylesheet" href="<?= $rootPath ?? '' ?>css/style.css">
</head>
<body>

<nav class="topnav">
    <div class="brand">NEXA<span>CRM</span></div>
    <div class="nav-right">
        <div class="user-info">
            <strong><?= htmlspecialchars($_SESSION['name'] ?? '') ?></strong>
            <?= ucfirst($_SESSION['role'] ?? '') ?> &mdash;
            <span style="color:#a78bfa"><?= htmlspecialchars($_SESSION['company_name'] ?? '') ?></span>
        </div>
        <a href="<?= $rootPath ?? '' ?>logout.php" class="logout-btn">&#x2192; Logout</a>
    </div>
</nav>

<?php $current = basename($_SERVER['PHP_SELF']); $role = $_SESSION['role'] ?? ''; ?>
<aside class="sidebar">
    <a href="<?= $rootPath ?? '' ?>dashboard.php" class="<?= $current==='dashboard.php'?'active':'' ?>">
        <span class="icon">&#9783;</span> Dashboard
    </a>

    <?php if ($role === 'manager'): ?>
    <!-- ===== MANAGER NAVIGATION ===== -->
    <div class="section-label">Management</div>
    <a href="<?= $rootPath ?? '' ?>sales_people.php" class="<?= $current==='sales_people.php'?'active':'' ?>">
        <span class="icon">&#128100;</span> Sales People
    </a>
    <a href="<?= $rootPath ?? '' ?>contact.php" class="<?= $current==='contact.php'?'active':'' ?>">
        <span class="icon">&#128101;</span> Contacts
    </a>
    <a href="<?= $rootPath ?? '' ?>tasks.php" class="<?= $current==='tasks.php'?'active':'' ?>">
        <span class="icon">&#9745;</span> Tasks
    </a>

    <div class="section-label">Sales Pipeline</div>
    <a href="<?= $rootPath ?? '' ?>leads.php" class="<?= $current==='leads.php'?'active':'' ?>">
        <span class="icon">&#127919;</span> Leads
    </a>
    <a href="<?= $rootPath ?? '' ?>opportunity.php" class="<?= $current==='opportunity.php'?'active':'' ?>">
        <span class="icon">&#128200;</span> Opportunities
    </a>
    <a href="<?= $rootPath ?? '' ?>customer_won.php" class="<?= $current==='customer_won.php'?'active':'' ?>">
        <span class="icon">&#127942;</span> Won Deals
    </a>

    <div class="section-label">Communication</div>
    <a href="<?= $rootPath ?? '' ?>mail.php" class="<?= $current==='mail.php'?'active':'' ?>">
        <span class="icon">&#9993;</span> Send Email
    </a>
    <a href="<?= $rootPath ?? '' ?>email_settings.php" class="<?= $current==='email_settings.php'?'active':'' ?>">
        <span class="icon">&#9881;</span> Email Settings
    </a>
    <?php endif; ?>

    <?php if ($role === 'sales'): ?>
    <!-- ===== SALES EXEC NAVIGATION ===== -->
    <div class="section-label">My Pipeline</div>
    <a href="<?= $rootPath ?? '' ?>leads.php" class="<?= $current==='leads.php'?'active':'' ?>">
        <span class="icon">&#127919;</span> My Leads
        <span style="font-size:.7rem;color:var(--muted);display:block;padding-left:1.6rem;margin-top:-2px">Add &amp; track prospects</span>
    </a>
    <a href="<?= $rootPath ?? '' ?>contact.php" class="<?= $current==='contact.php'?'active':'' ?>">
        <span class="icon">&#128101;</span> My Contacts
        <span style="font-size:.7rem;color:var(--muted);display:block;padding-left:1.6rem;margin-top:-2px">View phone &amp; email</span>
    </a>
    <a href="<?= $rootPath ?? '' ?>opportunity.php" class="<?= $current==='opportunity.php'?'active':'' ?>">
        <span class="icon">&#128200;</span> Opportunities
    </a>
    <a href="<?= $rootPath ?? '' ?>customer_won.php" class="<?= $current==='customer_won.php'?'active':'' ?>">
        <span class="icon">&#127942;</span> Won Deals
    </a>
    <a href="<?= $rootPath ?? '' ?>tasks.php" class="<?= $current==='tasks.php'?'active':'' ?>">
        <span class="icon">&#9745;</span> My Tasks
    </a>

    <div class="section-label">Communication</div>
    <a href="<?= $rootPath ?? '' ?>mail.php" class="<?= $current==='mail.php'?'active':'' ?>">
        <span class="icon">&#9993;</span> Send Email
    </a>
    <a href="<?= $rootPath ?? '' ?>email_settings.php" class="<?= $current==='email_settings.php'?'active':'' ?>">
        <span class="icon">&#9881;</span> Email Settings
    </a>
    <?php endif; ?>
</aside>

<div class="main">
