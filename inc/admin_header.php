<?php
// inc/admin_header.php
// Uses the SAME .topnav and .sidebar CSS classes as the CRM pages
// so the admin panel looks identical in style to the CRM.
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Admin') ?> | NEXACRM Admin</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- Same .topnav class as CRM — same gradient, same height, same font -->
<nav class="topnav">
    <div style="display:flex;align-items:center;gap:10px">
        <div class="brand">NEXA<span>CRM</span></div>
        <span style="background:rgba(255,255,255,.18);color:#fff;padding:3px 9px;border-radius:20px;font-size:.68rem;font-weight:700;letter-spacing:.8px;text-transform:uppercase">
            Super Admin
        </span>
    </div>
    <div class="nav-right">
        <div class="user-info">
            <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? '') ?></strong>
            Platform Administrator
        </div>
        <a href="logout.php" class="logout-btn">&#x2192; Logout</a>
    </div>
</nav>

<!-- Same .sidebar class as CRM -->
<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
    <a href="dashboard.php" class="<?= $cur === 'dashboard.php' ? 'active' : '' ?>">
        <span class="icon">&#9783;</span> Dashboard
    </a>

    <div class="section-label">Management</div>
    <a href="companies.php" class="<?= $cur === 'companies.php' ? 'active' : '' ?>">
        <span class="icon">&#127970;</span> Companies
    </a>
    <a href="users.php" class="<?= $cur === 'users.php' ? 'active' : '' ?>">
        <span class="icon">&#128101;</span> All Users
    </a>
    <a href="payments.php" class="<?= $cur === 'payments.php' ? 'active' : '' ?>">
        <span class="icon">&#128176;</span> Payments
    </a>

    <div class="section-label">Settings</div>
    <a href="plans.php" class="<?= $cur === 'plans.php' ? 'active' : '' ?>">
        <span class="icon">&#128181;</span> Plan Pricing
    </a>
</aside>

<!-- Same .main wrapper as CRM -->
<div class="main">
