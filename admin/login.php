<?php
// admin/login.php
session_start();

if (!empty($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit; }

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $hash = md5($password);
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE email=? AND password=?");
        $stmt->bind_param("ss", $email, $hash);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $_SESSION['admin_id']   = $row['id'];
            $_SESSION['admin_name'] = $row['name'];
            header("Location: dashboard.php");
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | NEXACRM</title>
<link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- Uses the exact same .login-bg and .login-card classes as home.php -->
<div class="login-bg">
    <div class="login-card">

        <div class="brand">NEXA<span>CRM</span></div>
        <p class="sub">
            <span style="background:rgba(124,58,237,.2);border:1px solid rgba(124,58,237,.4);color:#a78bfa;padding:3px 12px;border-radius:20px;font-size:.72rem;font-weight:700;letter-spacing:.6px;text-transform:uppercase">
                &#128737; Super Admin
            </span>
        </p>

        <?php if ($error): ?>
        <div class="alert alert-error" style="margin-bottom:16px">&#9888; <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Admin Email</label>
                <input type="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       placeholder="admin@nexacrm.com" required>
            </div>
            <div class="form-group" style="margin-bottom:16px">
                <label>Password</label>
                <input type="password" name="password" placeholder="Admin password" required>
            </div>
            <button type="submit" class="btn-login">Login to Admin Panel &rarr;</button>
        </form>

        <div class="demo-box">
            <strong>&#128273; Demo Admin Credentials</strong><br>
            Email: admin@nexacrm.com &nbsp;|&nbsp; Password: admin123
        </div>

        <p style="text-align:center;margin-top:16px;font-size:.78rem;color:var(--muted)">
            <a href="../home.php" style="color:var(--muted)">&larr; Back to CRM Login</a>
        </p>

    </div>
</div>

</body>
</html>
