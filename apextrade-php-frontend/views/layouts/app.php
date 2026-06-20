<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'ApexTrade') ?></title>
    <?= Csrf::metaTag() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
    <?php if (strpos($_SERVER['REQUEST_URI'] ?? '', '/traders') === 0): ?>
    <link rel="stylesheet" href="<?= asset('assets/css/traders-modern.css') ?>">
    <?php endif; ?>
</head>
<body class="app-body">

<!-- ====== SIDEBAR ====== -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">A</div>
        <span class="sidebar-logo-text">ApexTrade</span>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-group">
            <span class="sidebar-group-label">Main</span>
            <a href="<?= url('dashboard') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/dashboard' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span class="sidebar-label">Dashboard</span>
            </a>
            <a href="<?= url('portfolio') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/portfolio' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                </svg>
                <span class="sidebar-label">Portfolio</span>
            </a>
            <a href="<?= url('investment') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/investment' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
                <span class="sidebar-label">Invest</span>
            </a>
            <a href="<?= url('traders') ?>" class="sidebar-item <?= strpos($_SERVER['REQUEST_URI'], '/traders') === 0 ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span class="sidebar-label">Copy Trading</span>
            </a>
            <a href="<?= url('markets') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/markets' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                </svg>
                <span class="sidebar-label">Markets</span>
            </a>
        </div>

        <div class="sidebar-group">
            <span class="sidebar-group-label">Finance</span>
            <a href="<?= url('wallet/deposit') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/wallet/deposit' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                    <line x1="8" y1="12" x2="16" y2="12"/>
                </svg>
                <span class="sidebar-label">Deposit</span>
            </a>
            <a href="<?= url('wallet') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/wallet' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                <span class="sidebar-label">Withdraw</span>
            </a>
            <a href="<?= url('wallet') ?>" class="sidebar-item">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                <span class="sidebar-label">Transactions</span>
            </a>
        </div>

        <div class="sidebar-group">
            <span class="sidebar-group-label">Account</span>
            <a href="<?= url('profile') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/profile' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
                </svg>
                <span class="sidebar-label">Profile</span>
            </a>
            <a href="<?= url('kyc') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/kyc' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
                    <line x1="16" y1="17" x2="8" y2="17"/><line x1="12" y1="18" x2="12" y2="18"/>
                </svg>
                <span class="sidebar-label">KYC</span>
            </a>
            <a href="<?= url('support') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/support' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <span class="sidebar-label">Support</span>
            </a>
            <a href="<?= url('security') ?>" class="sidebar-item <?= $_SERVER['REQUEST_URI'] === '/security' ? 'active' : '' ?>">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"/><path d="M19.07 4.93A10 10 0 1 0 4.93 19.07"/>
                    <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83"/>
                </svg>
                <span class="sidebar-label">Settings</span>
            </a>
            <form method="POST" action="<?= url('logout') ?>" style="display:contents;">
                <?= Csrf::field() ?>
                <button type="submit" class="sidebar-item sidebar-signout">
                    <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span class="sidebar-label">Sign Out</span>
                </button>
            </form>
        </div>
    </nav>
</aside>

<!-- ====== SIDEBAR OVERLAY (mobile) ====== -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ====== TOP NAVBAR ====== -->
<header class="app-navbar" id="appNavbar">
    <div class="app-navbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
    </div>

    <!-- Live Ticker -->
    <div class="navbar-ticker" id="navbarTicker">
        <div class="ticker-scroll" id="tickerScroll">
            <span class="tick-item"><span class="tick-sym">BTC</span><span class="tick-price" id="nb-btc">$67,420</span><span class="tick-chg up" id="nb-btc-c">+2.4%</span></span>
            <span class="tick-sep">·</span>
            <span class="tick-item"><span class="tick-sym">ETH</span><span class="tick-price" id="nb-eth">$3,521</span><span class="tick-chg up" id="nb-eth-c">+1.8%</span></span>
            <span class="tick-sep">·</span>
            <span class="tick-item"><span class="tick-sym">SOL</span><span class="tick-price" id="nb-sol">$178.9</span><span class="tick-chg up" id="nb-sol-c">+3.1%</span></span>
            <span class="tick-sep">·</span>
            <span class="tick-item"><span class="tick-sym">BNB</span><span class="tick-price" id="nb-bnb">$412.3</span><span class="tick-chg down" id="nb-bnb-c">-0.5%</span></span>
            <span class="tick-sep">·</span>
            <span class="tick-item"><span class="tick-sym">XRP</span><span class="tick-price" id="nb-xrp">$0.624</span><span class="tick-chg up" id="nb-xrp-c">+0.9%</span></span>
        </div>
    </div>

    <div class="app-navbar-right">
        <!-- Notification Bell -->
        <button class="nav-icon-btn" id="notifBell" aria-label="Notifications">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            </svg>
            <span class="notif-dot" id="notifDot"></span>
        </button>

        <!-- User Avatar -->
        <div class="nav-avatar">
            <div class="nav-avatar-img">
                <?= strtoupper(substr(Session::get('user')['first_name'] ?? Session::get('user')['username'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="nav-avatar-info">
                <span class="nav-avatar-name"><?= e(Session::get('user')['first_name'] ?? Session::get('user')['username'] ?? 'User') ?></span>
                <span class="nav-avatar-role">Investor</span>
            </div>
        </div>
    </div>
</header>

<!-- ====== NOTIFICATION DRAWER ====== -->
<div class="notif-overlay" id="notifOverlay"></div>
<aside class="notif-drawer" id="notifDrawer">
    <div class="notif-header">
        <h3>Notifications</h3>
        <button class="notif-close" id="notifClose">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
    </div>
    <div class="notif-list">
        <div class="notif-item unread">
            <div class="notif-unread-dot"></div>
            <div class="notif-icon" style="background: rgba(16,185,129,0.12); color: #10b981;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
            </div>
            <div class="notif-body">
                <p class="notif-title">Profit credited to your account</p>
                <p class="notif-sub">+$184.20 Gold Plan monthly return</p>
                <span class="notif-time">2 min ago</span>
            </div>
        </div>
        <div class="notif-item unread">
            <div class="notif-unread-dot"></div>
            <div class="notif-icon" style="background: rgba(102,126,234,0.12); color: #667eea;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
            <div class="notif-body">
                <p class="notif-title">Alex K. opened a new trade</p>
                <p class="notif-sub">BTC/USDT Long · Your copy is active</p>
                <span class="notif-time">18 min ago</span>
            </div>
        </div>
        <div class="notif-item unread">
            <div class="notif-unread-dot"></div>
            <div class="notif-icon" style="background: rgba(245,158,11,0.12); color: #f59e0b;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
            <div class="notif-body">
                <p class="notif-title">KYC verification required</p>
                <p class="notif-sub">Complete verification to unlock withdrawals</p>
                <span class="notif-time">1 hr ago</span>
            </div>
        </div>
        <div class="notif-item">
            <div class="notif-icon" style="background: rgba(16,185,129,0.12); color: #10b981;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div class="notif-body">
                <p class="notif-title">Deposit confirmed</p>
                <p class="notif-sub">$500.00 USDT added to your balance</p>
                <span class="notif-time">3 hrs ago</span>
            </div>
        </div>
        <div class="notif-item">
            <div class="notif-icon" style="background: rgba(102,126,234,0.12); color: #667eea;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div class="notif-body">
                <p class="notif-title">Referral bonus earned</p>
                <p class="notif-sub">$25.00 from Sarah M.'s first deposit</p>
                <span class="notif-time">Yesterday</span>
            </div>
        </div>
    </div>
</aside>

<!-- ====== MAIN CONTENT ====== -->
<main class="app-main" id="appMain">
    <?php if (Session::has('success')): ?>
        <div class="alert alert-success"><?= e(Session::get('success')) ?><?php Session::remove('success'); ?></div>
    <?php endif; ?>
    <?php if (Session::has('error')): ?>
        <div class="alert alert-error"><?= e(Session::get('error')) ?><?php Session::remove('error'); ?></div>
    <?php endif; ?>

    <?= $content ?? '' ?>
</main>

<div id="toast-container"></div>

<script src="/apextrade/apextrade-php-frontend/public/assets/js/api.js"></script>
<script src="/apextrade/apextrade-php-frontend/public/assets/js/components/toast.js"></script>
<parameter name="newStr"><script src="/apextrade/apextrade-php-frontend/public/assets/js/api.js"></script>
<script src="/apextrade/apextrade-php-frontend/public/assets/js/components/toast.js"></script>
<script src="/apextrade/apextrade-php-frontend/public/assets/js/components/modal.js"></script>
<script src="/apextrade/apextrade-php-frontend/public/assets/js/app.js"></script>
<script src="/apextrade/apextrade-php-frontend/public/assets/js/dashboard.js"></script>
<?php if (strpos($_SERVER['REQUEST_URI'] ?? '', '/traders') === 0): ?>
<script src="<?= asset('assets/js/sparkline.js') ?>"></script>
<script src="<?= asset('assets/js/traders.js') ?>"></script>
<?php endif; ?>
</body>
</html>
