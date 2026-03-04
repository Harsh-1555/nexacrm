<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NEXACRM – Smart CRM for Modern Sales Teams</title>
<link rel="stylesheet" href="css/style.css">
<style>
/* Landing page extra styles */
body { font-family: 'Inter', system-ui, sans-serif; }

.landing-nav {
    position: fixed; top: 0; left: 0; right: 0; z-index: 100;
    height: 64px;
    background: rgba(15,14,23,.9);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(124,58,237,.2);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 48px;
}
.landing-nav .brand { font-size: 1.4rem; font-weight: 800; color: #fff; }
.landing-nav .brand span { color: #a78bfa; }
.landing-nav .nav-btn {
    background: linear-gradient(90deg,#7c3aed,#a855f7);
    color: #fff; padding: 9px 22px; border-radius: 8px;
    font-weight: 600; font-size: .9rem; transition: box-shadow .2s;
}
.landing-nav .nav-btn:hover {
    box-shadow: 0 0 20px rgba(124,58,237,.5); color: #fff;
}

.hero {
    min-height: 100vh;
    background: radial-gradient(ellipse at 60% 40%, rgba(124,58,237,.25) 0%, transparent 70%),
                linear-gradient(160deg, #0f0e17 0%, #1a1828 50%, #0f0e17 100%);
    display: flex; align-items: center; justify-content: center;
    text-align: center; padding: 100px 24px 60px;
}
.hero-inner { max-width: 700px; }
.hero .tag {
    display: inline-block;
    background: rgba(124,58,237,.2);
    border: 1px solid rgba(124,58,237,.4);
    color: #a78bfa; padding: 5px 14px; border-radius: 20px;
    font-size: .78rem; font-weight: 600; letter-spacing: .5px;
    text-transform: uppercase; margin-bottom: 28px;
}
.hero h1 {
    font-size: 3.2rem; font-weight: 800; line-height: 1.15;
    background: linear-gradient(135deg, #fff 30%, #a78bfa 100%);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    background-clip: text; margin-bottom: 20px;
}
.hero p {
    color: #8b87a8; font-size: 1.1rem; line-height: 1.7; margin-bottom: 36px;
}
.hero .cta-group { display: flex; gap: 14px; justify-content: center; }
.hero .btn-cta {
    background: linear-gradient(90deg,#7c3aed,#a855f7);
    color: #fff; padding: 14px 32px; border-radius: 10px;
    font-size: 1rem; font-weight: 700;
    transition: box-shadow .2s, transform .1s;
}
.hero .btn-cta:hover {
    box-shadow: 0 8px 30px rgba(124,58,237,.5);
    transform: translateY(-2px); color: #fff;
}
.hero .btn-ghost {
    background: transparent;
    border: 2px solid rgba(124,58,237,.5);
    color: #a78bfa; padding: 13px 30px; border-radius: 10px;
    font-size: 1rem; font-weight: 600;
    transition: background .2s;
}
.hero .btn-ghost:hover { background: rgba(124,58,237,.1); }

/* Features */
.features {
    padding: 80px 48px;
    background: var(--bg2);
}
.features-inner { max-width: 1100px; margin: 0 auto; }
.features h2 {
    text-align: center; font-size: 1.9rem; font-weight: 800;
    color: #fff; margin-bottom: 10px;
}
.features .sub { text-align: center; color: #8b87a8; margin-bottom: 50px; }
.feat-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
}
.feat-card {
    background: var(--bg3);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 28px 24px;
    transition: border-color .2s;
}
.feat-card:hover { border-color: rgba(124,58,237,.4); }
.feat-card .fi { font-size: 2rem; margin-bottom: 14px; }
.feat-card h3 { font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 8px; }
.feat-card p  { font-size: .83rem; color: #8b87a8; line-height: 1.6; }

/* Footer */
.landing-footer {
    background: var(--bg);
    border-top: 1px solid var(--border);
    padding: 28px 48px;
    text-align: center;
    color: #8b87a8; font-size: .82rem;
}
.landing-footer strong { color: #a78bfa; }
</style>
</head>
<body>

<!-- NAV -->
<nav class="landing-nav">
    <div class="brand">NEXA<span>CRM</span></div>
    <div style="display:flex;align-items:center;gap:22px">
        <a href="pricing.php" style="color:#8b87a8;font-size:.9rem;font-weight:500">Pricing</a>
        <a href="home.php"    style="color:#8b87a8;font-size:.9rem;font-weight:500">Login</a>
        <a href="pricing.php" class="nav-btn">Get Started &rarr;</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-inner">
        <div class="tag">&#127775; Modern CRM Platform</div>
        <h1>Smart CRM for Modern Sales Teams</h1>
        <p>Manage leads, track opportunities, automate tasks and close more deals &mdash; all in one beautiful, fast dashboard.</p>
        <div class="cta-group">
            <a href="pricing.php" class="btn-cta">Start Free Trial &rarr;</a>
            <a href="#features" class="btn-ghost">See Features</a>
        </div>
    </div>
</section>

<!-- FEATURES -->
<section class="features" id="features">
    <div class="features-inner">
        <h2>Everything your team needs</h2>
        <p class="sub">Built for both managers and sales executives</p>
        <div class="feat-grid">
            <div class="feat-card">
                <div class="fi">&#128101;</div>
                <h3>Contact Management</h3>
                <p>Organise all your contacts with full details, status tracking and budget information.</p>
            </div>
            <div class="feat-card">
                <div class="fi">&#127919;</div>
                <h3>Leads Pipeline</h3>
                <p>Track every lead from first contact through to qualified prospect, with full notes history.</p>
            </div>
            <div class="feat-card">
                <div class="fi">&#128200;</div>
                <h3>Opportunities</h3>
                <p>Monitor deal values, stages, and expected close dates across your whole pipeline.</p>
            </div>
            <div class="feat-card">
                <div class="fi">&#9745;</div>
                <h3>Task Tracking</h3>
                <p>Never miss a follow-up. Assign tasks, set due dates, and mark them complete.</p>
            </div>
            <div class="feat-card">
                <div class="fi">&#128100;</div>
                <h3>Sales Team Management</h3>
                <p>Managers can view all sales reps, their contacts and performance at a glance.</p>
            </div>
            <div class="feat-card">
                <div class="fi">&#127942;</div>
                <h3>Won Deals</h3>
                <p>Celebrate and analyse your won customers and closed opportunities in one place.</p>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="landing-footer">
    &copy; 2026 <strong>NEXACRM</strong>. All Rights Reserved.
</footer>

</body>
</html>
