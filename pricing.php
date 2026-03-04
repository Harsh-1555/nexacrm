<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pricing | NEXACRM</title>
<link rel="stylesheet" href="css/style.css">
<style>
body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); color: var(--text); }

/* ---- NAV ---- */
.landing-nav {
    position: fixed; top: 0; left: 0; right: 0; z-index: 100;
    height: 64px;
    background: rgba(15,14,23,.92);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(124,58,237,.2);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 48px;
}
.landing-nav .brand { font-size: 1.4rem; font-weight: 800; color: #fff; }
.landing-nav .brand span { color: #a78bfa; }
.landing-nav .nav-links { display: flex; align-items: center; gap: 20px; }
.landing-nav .nav-links a { color: #8b87a8; font-size: .9rem; font-weight: 500; transition: color .2s; }
.landing-nav .nav-links a:hover { color: #fff; }
.landing-nav .nav-btn {
    background: linear-gradient(90deg,#7c3aed,#a855f7);
    color: #fff; padding: 8px 20px; border-radius: 8px;
    font-weight: 600; font-size: .88rem;
}
.landing-nav .nav-btn:hover { box-shadow: 0 0 16px rgba(124,58,237,.5); color: #fff; }

/* ---- PAGE WRAP ---- */
.pricing-page { padding: 100px 24px 60px; max-width: 1100px; margin: 0 auto; }

.pricing-hero { text-align: center; margin-bottom: 48px; }
.pricing-hero .tag {
    display: inline-block;
    background: rgba(124,58,237,.2); border: 1px solid rgba(124,58,237,.4);
    color: #a78bfa; padding: 5px 14px; border-radius: 20px;
    font-size: .78rem; font-weight: 600; letter-spacing: .5px;
    text-transform: uppercase; margin-bottom: 20px;
}
.pricing-hero h1 {
    font-size: 2.6rem; font-weight: 800; color: #fff; margin-bottom: 12px;
}
.pricing-hero p { color: #8b87a8; font-size: 1rem; }

/* ---- BILLING TOGGLE (pure CSS form-based) ---- */
.billing-switcher {
    display: flex; justify-content: center;
    gap: 0; margin-bottom: 40px;
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 4px;
    width: fit-content;
    margin-left: auto; margin-right: auto;
}
.billing-switcher a {
    padding: 8px 22px; border-radius: 7px;
    font-size: .875rem; font-weight: 600;
    color: var(--muted); transition: all .2s;
    position: relative;
}
.billing-switcher a.active {
    background: linear-gradient(90deg,#7c3aed,#a855f7);
    color: #fff;
}
.billing-switcher a .save-tag {
    position: absolute; top: -10px; right: -8px;
    background: #16a34a; color: #fff;
    font-size: .6rem; font-weight: 700; padding: 2px 5px;
    border-radius: 6px; letter-spacing: .3px;
}

/* ---- PLANS GRID ---- */
.plans-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}
@media(max-width:860px){ .plans-grid { grid-template-columns: 1fr; } }

.plan-card {
    background: var(--bg2);
    border: 1px solid var(--border);
    border-radius: 18px;
    padding: 32px 28px;
    display: flex; flex-direction: column;
    position: relative; transition: border-color .2s;
}
.plan-card:hover { border-color: rgba(124,58,237,.4); }
.plan-card.featured {
    border-color: rgba(124,58,237,.6);
    background: linear-gradient(160deg, rgba(124,58,237,.12) 0%, var(--bg2) 60%);
}
.plan-card .popular-tag {
    position: absolute; top: -13px; left: 50%; transform: translateX(-50%);
    background: linear-gradient(90deg,#7c3aed,#a855f7);
    color: #fff; font-size: .72rem; font-weight: 700;
    padding: 4px 16px; border-radius: 20px; letter-spacing: .5px;
    white-space: nowrap;
}
.plan-card .plan-name {
    font-size: .8rem; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1px; color: #a78bfa; margin-bottom: 10px;
}
.plan-card .plan-price {
    font-size: 2.8rem; font-weight: 800; color: #fff; line-height: 1;
}
.plan-card .plan-price sup { font-size: 1.2rem; vertical-align: top; margin-top: 8px; }
.plan-card .plan-price .per { font-size: .85rem; font-weight: 500; color: var(--muted); }
.plan-card .billed-note {
    font-size: .76rem; color: var(--muted); margin-top: 4px; margin-bottom: 20px;
}
.plan-card .billed-note strong { color: #6ee7b7; }
.plan-card .divider { border: none; border-top: 1px solid var(--border); margin: 18px 0; }
.plan-card .features-list { list-style: none; padding: 0; margin: 0 0 24px; flex: 1; }
.plan-card .features-list li {
    padding: 6px 0; font-size: .86rem; color: var(--text);
    display: flex; align-items: flex-start; gap: 8px;
}
.plan-card .features-list li .ck { color: #6ee7b7; font-size: .9rem; flex-shrink: 0; margin-top: 1px; }
.plan-card .features-list li .xk { color: #6b7280; font-size: .9rem; flex-shrink: 0; margin-top: 1px; }
.plan-card .features-list li.dim { color: #6b7280; }

.plan-card .btn-choose {
    display: block; text-align: center;
    padding: 12px; border-radius: 10px;
    font-size: .9rem; font-weight: 700;
    transition: all .2s;
}
.plan-card.featured .btn-choose {
    background: linear-gradient(90deg,#7c3aed,#a855f7); color: #fff;
}
.plan-card.featured .btn-choose:hover { box-shadow: 0 4px 20px rgba(124,58,237,.5); color: #fff; }
.plan-card:not(.featured) .btn-choose {
    background: var(--bg3); color: var(--text);
    border: 1px solid var(--border);
}
.plan-card:not(.featured) .btn-choose:hover { border-color: rgba(124,58,237,.5); color: #fff; }

/* ---- FAQ / note ---- */
.pricing-note {
    text-align: center; margin-top: 44px;
    color: var(--muted); font-size: .85rem; line-height: 1.8;
}
.pricing-note a { color: #a78bfa; }

/* ---- FOOTER ---- */
.landing-footer {
    background: var(--bg); border-top: 1px solid var(--border);
    padding: 24px 48px; text-align: center;
    color: #8b87a8; font-size: .82rem; margin-top: 60px;
}
.landing-footer strong { color: #a78bfa; }
</style>
</head>
<body>

<!-- NAV -->
<nav class="landing-nav">
    <a href="index.php" class="brand">NEXA<span>CRM</span></a>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="pricing.php">Pricing</a>
        <a href="home.php">Login</a>
        <a href="register.php" class="nav-btn">Sign Up Free &rarr;</a>
    </div>
</nav>

<?php
// Determine active billing cycle from URL param (default: monthly)
$cycle = $_GET['cycle'] ?? 'monthly';
if (!in_array($cycle, ['monthly','halfyearly','yearly'])) $cycle = 'monthly';

// Load prices from DB
require_once 'config/Database.php';
require_once 'config/Prices.php';
$_db = (new Database())->getConnection();
$prices = getPrices($_db);


$cycleLabel = [
    'monthly'    => 'Billed monthly',
    'halfyearly' => 'Billed every 6 months',
    'yearly'     => 'Billed annually',
];

$savingsLabel = [
    'halfyearly' => 'Save 13%',
    'yearly'     => 'Save 21%',
];
?>

<div class="pricing-page">

    <div class="pricing-hero">
        <div class="tag">&#128176; Simple, Transparent Pricing</div>
        <h1>Choose the plan that fits your team</h1>
        <p>No hidden fees. Cancel anytime. All plans include a 14-day free trial.</p>
    </div>

    <!-- Billing Cycle Switcher -->
    <div class="billing-switcher">
        <a href="pricing.php?cycle=monthly"
           class="<?= $cycle==='monthly' ? 'active' : '' ?>">Monthly</a>
        <a href="pricing.php?cycle=halfyearly"
           class="<?= $cycle==='halfyearly' ? 'active' : '' ?>">
            6 Months
            <?php if($cycle!=='halfyearly'): ?>
            <span class="save-tag">-13%</span>
            <?php endif; ?>
        </a>
        <a href="pricing.php?cycle=yearly"
           class="<?= $cycle==='yearly' ? 'active' : '' ?>">
            Yearly
            <?php if($cycle!=='yearly'): ?>
            <span class="save-tag">-21%</span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Plans -->
    <div class="plans-grid">

        <!-- STARTER -->
        <div class="plan-card">
            <div class="plan-name">&#127807; Starter</div>
            <div class="plan-price">
                <sup>&#8377;</sup><?= $prices['starter'][$cycle] ?>
                <span class="per"> /<?= $cycle==='monthly' ? 'mo' : ($cycle==='halfyearly' ? '6 mo' : 'yr') ?></span>
            </div>
            <div class="billed-note">
                <?= $cycleLabel[$cycle] ?>
                <?php if($cycle !== 'monthly'): ?>
                &nbsp;&mdash;&nbsp;<strong>Save <?= $savingsLabel[$cycle] ?></strong>
                <?php endif; ?>
            </div>
            <hr class="divider">
            <ul class="features-list">
                <li><span class="ck">&#10003;</span> Up to 3 sales users</li>
                <li><span class="ck">&#10003;</span> 500 contacts</li>
                <li><span class="ck">&#10003;</span> Leads pipeline</li>
                <li><span class="ck">&#10003;</span> Task management</li>
                <li><span class="ck">&#10003;</span> Email support</li>
                <li class="dim"><span class="xk">&#10007;</span> Opportunities module</li>
                <li class="dim"><span class="xk">&#10007;</span> Advanced reporting</li>
                <li class="dim"><span class="xk">&#10007;</span> Priority support</li>
            </ul>
            <a href="register.php?plan=starter&cycle=<?= $cycle ?>" class="btn-choose">
                Get Started &rarr;
            </a>
        </div>

        <!-- PRO (featured) -->
        <div class="plan-card featured">
            <div class="popular-tag">&#11088; Most Popular</div>
            <div class="plan-name">&#128640; Pro</div>
            <div class="plan-price">
                <sup>&#8377;</sup><?= $prices['pro'][$cycle] ?>
                <span class="per"> /<?= $cycle==='monthly' ? 'mo' : ($cycle==='halfyearly' ? '6 mo' : 'yr') ?></span>
            </div>
            <div class="billed-note">
                <?= $cycleLabel[$cycle] ?>
                <?php if($cycle !== 'monthly'): ?>
                &nbsp;&mdash;&nbsp;<strong>Save <?= $savingsLabel[$cycle] ?></strong>
                <?php endif; ?>
            </div>
            <hr class="divider">
            <ul class="features-list">
                <li><span class="ck">&#10003;</span> Up to 10 sales users</li>
                <li><span class="ck">&#10003;</span> 5,000 contacts</li>
                <li><span class="ck">&#10003;</span> Leads pipeline</li>
                <li><span class="ck">&#10003;</span> Task management</li>
                <li><span class="ck">&#10003;</span> Opportunities module</li>
                <li><span class="ck">&#10003;</span> Priority email support</li>
                <li><span class="ck">&#10003;</span> Won deals dashboard</li>
                <li class="dim"><span class="xk">&#10007;</span> Advanced reporting</li>
            </ul>
            <a href="register.php?plan=pro&cycle=<?= $cycle ?>" class="btn-choose">
                Start Free Trial &rarr;
            </a>
        </div>

        <!-- ENTERPRISE -->
        <div class="plan-card">
            <div class="plan-name">&#127881; Enterprise</div>
            <div class="plan-price">
                <sup>&#8377;</sup><?= $prices['enterprise'][$cycle] ?>
                <span class="per"> /<?= $cycle==='monthly' ? 'mo' : ($cycle==='halfyearly' ? '6 mo' : 'yr') ?></span>
            </div>
            <div class="billed-note">
                <?= $cycleLabel[$cycle] ?>
                <?php if($cycle !== 'monthly'): ?>
                &nbsp;&mdash;&nbsp;<strong>Save <?= $savingsLabel[$cycle] ?></strong>
                <?php endif; ?>
            </div>
            <hr class="divider">
            <ul class="features-list">
                <li><span class="ck">&#10003;</span> Unlimited sales users</li>
                <li><span class="ck">&#10003;</span> Unlimited contacts</li>
                <li><span class="ck">&#10003;</span> Leads pipeline</li>
                <li><span class="ck">&#10003;</span> Task management</li>
                <li><span class="ck">&#10003;</span> Opportunities module</li>
                <li><span class="ck">&#10003;</span> Advanced reporting</li>
                <li><span class="ck">&#10003;</span> Won deals dashboard</li>
                <li><span class="ck">&#10003;</span> Dedicated support</li>
            </ul>
            <a href="register.php?plan=enterprise&cycle=<?= $cycle ?>" class="btn-choose">
                Get Started &rarr;
            </a>
        </div>

    </div><!-- /plans-grid -->

    <div class="pricing-note">
        All plans include a <strong style="color:#fff">14-day free trial</strong>. No credit card required to sign up.<br>
        Need help choosing? <a href="home.php">Contact us</a> &nbsp;|&nbsp;
        Already have an account? <a href="home.php">Login here</a>
    </div>

</div><!-- /pricing-page -->

<footer class="landing-footer">
    &copy; 2026 <strong>NEXACRM</strong>. All Rights Reserved.
</footer>

</body>
</html>
