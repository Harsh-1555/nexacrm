<?php
// ============================================================
//  home.php – CRM Login  (CHANGED: also stores company_name)
// ============================================================
session_start();

require_once 'config/Database.php';
require_once 'class/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

if ($user->loggedIn()) { header("Location: dashboard.php"); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user->email    = trim($_POST['email']    ?? '');
    $user->password = trim($_POST['password'] ?? '');
    $user->role     = trim($_POST['role']     ?? '');

    if (!$user->email || !$user->password || !$user->role) {
        $error = 'Please fill in all fields including your role.';
    } elseif ($user->login()) {
        // After login, fetch and store the company name in session
        $cid = (int)$_SESSION['company_id'];
        $res = $db->query("SELECT name FROM companies WHERE id=$cid LIMIT 1");
        if ($row = $res->fetch_assoc()) {
            $_SESSION['company_name'] = $row['name'];
        }
        header("Location: dashboard.php");
        exit;
    } else {
        $error = 'Invalid email, password, or role. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | NEXACRM</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="login-bg">
    <div class="login-card">

        <div class="brand">NEXA<span>CRM</span></div>
        <p class="sub">Sign in to your workspace</p>

        <?php if ($error): ?>
        <div class="alert alert-error">&#9888; <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="you@company.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>
            <div class="form-group">
                <label>Login As</label>
                <select name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="manager" <?= ($_POST['role']??'')==='manager'?'selected':'' ?>>Sales Manager</option>
                    <option value="sales"   <?= ($_POST['role']??'')==='sales'  ?'selected':'' ?>>Sales Executive</option>
                </select>
            </div>
            <button type="submit" class="btn-login">Login to NEXACRM &rarr;</button>
        </form>

        <div class="demo-box">
            <strong>&#128273; Demo Credentials (password: 123)</strong><br><br>
            <b>Company 1 – TechCorp Solutions</b><br>
            Manager: manager@techcorp.com<br>
            Sales: mark@techcorp.com<br><br>
            <b>Company 2 – RetailPlus Ltd</b><br>
            Manager: manager@retailplus.com<br>
            Sales: lisa@retailplus.com
        </div>

        <p style="text-align:center;margin-top:18px;font-size:.78rem;color:var(--muted)">
            Don't have an account? <a href="pricing.php" style="color:#a78bfa">Sign up here &rarr;</a>
        </p>

        <p style="text-align:center;margin-top:8px;font-size:.78rem;color:var(--muted)">
            Platform Admin? <a href="admin/login.php" style="color:#a78bfa">Admin Panel &rarr;</a>
        </p>

    </div>
</div>

</body>
</html>
