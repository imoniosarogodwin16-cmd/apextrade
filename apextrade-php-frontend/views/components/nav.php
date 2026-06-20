<nav class="navbar">
    <div class="nav-container">
        <a href="<?= Session::isAuthenticated() ? '/dashboard' : '/' ?>" class="nav-logo">
            <div class="nav-logo-icon">A</div>
            <span>ApexTrade</span>
        </a>
        
        <div style="display: flex; align-items: center; gap: 1rem;">
            <button id="theme-toggle" class="btn btn-secondary btn-sm" style="padding: 0.5rem; border-radius: 50%; width: 44px; height: 44px;">
                🌙
            </button>
            <button class="hamburger-icon" aria-label="Toggle menu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
        
        <ul class="nav-menu">
            <li><a href="/dashboard" class="<?= $_SERVER['REQUEST_URI'] === '/dashboard' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="/traders" class="<?= strpos($_SERVER['REQUEST_URI'], '/traders') === 0 ? 'active' : '' ?>">Traders</a></li>
            <li><a href="/portfolio" class="<?= $_SERVER['REQUEST_URI'] === '/portfolio' ? 'active' : '' ?>">Portfolio</a></li>
            <li><a href="/markets" class="<?= $_SERVER['REQUEST_URI'] === '/markets' ? 'active' : '' ?>">Markets</a></li>
            <li><a href="/wallet" class="<?= $_SERVER['REQUEST_URI'] === '/wallet' ? 'active' : '' ?>">Wallet</a></li>
            <li><a href="/investment" class="<?= $_SERVER['REQUEST_URI'] === '/investment' ? 'active' : '' ?>">Investment</a></li>
            <li><a href="/kyc" class="<?= $_SERVER['REQUEST_URI'] === '/kyc' ? 'active' : '' ?>">KYC</a></li>
            <li><a href="/security" class="<?= $_SERVER['REQUEST_URI'] === '/security' ? 'active' : '' ?>">Security</a></li>
            <?php if (Session::isAuthenticated() && (Session::get('user')['is_admin'] ?? false)): ?>
                <li><a href="/admin" class="<?= strpos($_SERVER['REQUEST_URI'], '/admin') === 0 ? 'active' : '' ?>">Admin</a></li>
            <?php endif; ?>
            <li><a href="/profile" class="<?= $_SERVER['REQUEST_URI'] === '/profile' ? 'active' : '' ?>">Profile</a></li>
            <li>
                <form method="POST" action="/logout" style="display: inline;">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm">Log out</button>
                </form>
            </li>
        </ul>
    </div>
</nav>

<script>
document.querySelector('.hamburger-icon')?.addEventListener('click', function() {
    document.querySelector('.nav-menu')?.classList.toggle('active');
});

// Theme toggle
const themeToggle = document.getElementById('theme-toggle');
const currentTheme = localStorage.getItem('theme') || 'light';

if (currentTheme === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
    themeToggle.textContent = '☀️';
}

themeToggle.addEventListener('click', () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    if (isDark) {
        document.documentElement.removeAttribute('data-theme');
        localStorage.setItem('theme', 'light');
        themeToggle.textContent = '🌙';
    } else {
        document.documentElement.setAttribute('data-theme', 'dark');
        localStorage.setItem('theme', 'dark');
        themeToggle.textContent = '☀️';
    }
});
</script>
