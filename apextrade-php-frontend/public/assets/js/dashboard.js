// ============================================
// ApexTrade Dashboard — Interactive JS
// ============================================

(function () {
    'use strict';

    // ============================================
    // Sidebar Toggle
    // ============================================
    const sidebar       = document.getElementById('sidebar');
    const appNavbar     = document.getElementById('appNavbar');
    const appMain       = document.getElementById('appMain');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay= document.getElementById('sidebarOverlay');

    let sidebarCollapsed = window.innerWidth < 900;

    function applySidebarState() {
        if (window.innerWidth < 900) {
            // Mobile: slide in/out
            const isOpen = sidebar.classList.contains('mobile-open');
            if (sidebarCollapsed) {
                sidebar.classList.remove('mobile-open');
                sidebarOverlay.classList.remove('active');
            }
        } else {
            // Desktop: collapse to icons
            sidebar.classList.toggle('collapsed', sidebarCollapsed);
            appNavbar.classList.toggle('sidebar-collapsed', sidebarCollapsed);
            appMain.classList.toggle('sidebar-collapsed', sidebarCollapsed);
        }
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            if (window.innerWidth < 900) {
                sidebar.classList.toggle('mobile-open');
                sidebarOverlay.classList.toggle('active');
            } else {
                sidebarCollapsed = !sidebarCollapsed;
                localStorage.setItem('sidebarCollapsed', sidebarCollapsed);
                applySidebarState();
            }
        });
    }

    sidebarOverlay?.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        sidebarOverlay.classList.remove('active');
    });

    // Restore collapse state
    const saved = localStorage.getItem('sidebarCollapsed');
    if (saved !== null) { sidebarCollapsed = saved === 'true'; }
    applySidebarState();

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 900) {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay.classList.remove('active');
        }
        applySidebarState();
    });

    // ============================================
    // Notification Drawer
    // ============================================
    const notifBell    = document.getElementById('notifBell');
    const notifDrawer  = document.getElementById('notifDrawer');
    const notifClose   = document.getElementById('notifClose');
    const notifOverlay = document.getElementById('notifOverlay');
    const notifDot     = document.getElementById('notifDot');

    function openDrawer()  { notifDrawer?.classList.add('open'); notifOverlay?.classList.add('active'); }
    function closeDrawer() { notifDrawer?.classList.remove('open'); notifOverlay?.classList.remove('active'); }

    notifBell?.addEventListener('click', () => {
        if (notifDrawer?.classList.contains('open')) closeDrawer();
        else { openDrawer(); if (notifDot) notifDot.style.display = 'none'; }
    });
    notifClose?.addEventListener('click', closeDrawer);
    notifOverlay?.addEventListener('click', closeDrawer);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDrawer(); });

    // ============================================
    // Copy Trader Toggles
    // ============================================
    document.querySelectorAll('.toggle-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.classList.toggle('on');
            const trader  = btn.dataset.trader;
            const isOn    = btn.classList.contains('on');
            btn.title = isOn ? 'Stop copying' : 'Start copying';

            // Visual feedback
            const row = btn.closest('.copy-trader-row');
            if (row) {
                row.style.opacity = isOn ? '1' : '0.6';
                row.style.transition = 'opacity 0.3s';
            }
        });
    });

    // ============================================
    // Chart Tab Switcher
    // ============================================
    const chartData = {
        '7d': {
            path: 'M40,160 C100,155 160,150 220,140 C280,130 340,135 400,120 C460,105 520,108 580,92 C620,82 650,78 660,72',
            area: 'M40,160 C100,155 160,150 220,140 C280,130 340,135 400,120 C460,105 520,108 580,92 C620,82 650,78 660,72 L660,185 L40,185 Z',
            dot: [660, 72],
            labels: ['Jun 8', 'Jun 9', 'Jun 11', 'Jun 13']
        },
        '1m': {
            path: 'M40,155 C80,150 110,145 140,135 C170,125 200,130 240,118 C280,106 310,110 350,92 C390,74 420,78 460,62 C500,46 530,55 570,42 C610,30 640,35 660,28',
            area: 'M40,155 C80,150 110,145 140,135 C170,125 200,130 240,118 C280,106 310,110 350,92 C390,74 420,78 460,62 C500,46 530,55 570,42 C610,30 640,35 660,28 L660,185 L40,185 Z',
            dot: [660, 28],
            labels: ['Jun 1', 'Jun 8', 'Jun 15', 'Jun 22']
        },
        '3m': {
            path: 'M40,170 C80,162 120,155 170,145 C220,135 270,140 320,125 C370,110 420,115 470,95 C520,75 560,80 600,60 C630,46 650,40 660,35',
            area: 'M40,170 C80,162 120,155 170,145 C220,135 270,140 320,125 C370,110 420,115 470,95 C520,75 560,80 600,60 C630,46 650,40 660,35 L660,185 L40,185 Z',
            dot: [660, 35],
            labels: ['Apr 1', 'Apr 22', 'May 15', 'Jun 6']
        },
        'all': {
            path: 'M40,175 C80,168 140,160 200,152 C260,144 320,148 380,132 C440,116 490,120 540,100 C580,86 610,74 640,58 C655,48 660,42 660,38',
            area: 'M40,175 C80,168 140,160 200,152 C260,144 320,148 380,132 C440,116 490,120 540,100 C580,86 610,74 640,58 C655,48 660,42 660,38 L660,185 L40,185 Z',
            dot: [660, 38],
            labels: ['Jan', 'Feb', 'Apr', 'Jun']
        }
    };

    const chartTabs = document.querySelectorAll('.chart-tab');
    const chartPath = document.getElementById('chartPath');
    const chartArea = document.getElementById('chartArea');
    const chartDot  = document.getElementById('chartDot');

    chartTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            chartTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            const range = tab.dataset.range;
            const d = chartData[range];
            if (d && chartPath) {
                chartPath.setAttribute('d', d.path);
                chartArea.setAttribute('d', d.area);
                chartDot.setAttribute('cx', d.dot[0]);
                chartDot.setAttribute('cy', d.dot[1]);
            }
        });
    });

    // ============================================
    // Copy Referral Link - Removed
    // ============================================

    // ============================================
    // Live Market Watch — Price Flicker
    // ============================================
    const coins = {
        btc:  { base: 67420,   priceEl: 'mw-btc-price', chgEl: 'mw-btc-chg',  rowEl: 'mw-btc',  fmt: v => '$' + v.toLocaleString('en-US', {minimumFractionDigits:2,maximumFractionDigits:2}),
                nbPriceEl: 'nb-btc', nbChgEl: 'nb-btc-c' },
        eth:  { base: 3521.8,  priceEl: 'mw-eth-price', chgEl: 'mw-eth-chg',  rowEl: 'mw-eth',  fmt: v => '$' + v.toFixed(2),
                nbPriceEl: 'nb-eth', nbChgEl: 'nb-eth-c' },
        sol:  { base: 178.9,   priceEl: 'mw-sol-price', chgEl: 'mw-sol-chg',  rowEl: 'mw-sol',  fmt: v => '$' + v.toFixed(2),
                nbPriceEl: 'nb-sol', nbChgEl: 'nb-sol-c' },
        bnb:  { base: 412.3,   priceEl: 'mw-bnb-price', chgEl: 'mw-bnb-chg',  rowEl: 'mw-bnb',  fmt: v => '$' + v.toFixed(2),
                nbPriceEl: 'nb-bnb', nbChgEl: 'nb-bnb-c' },
        xrp:  { base: 0.6240,  priceEl: 'mw-xrp-price', chgEl: 'mw-xrp-chg',  rowEl: 'mw-xrp',  fmt: v => '$' + v.toFixed(4),
                nbPriceEl: 'nb-xrp', nbChgEl: 'nb-xrp-c' },
    };

    function updatePrices() {
        Object.entries(coins).forEach(([, coin]) => {
            const change  = (Math.random() - 0.48) * 0.008;
            coin.base    *= (1 + change);
            const pct     = (change * 100).toFixed(2);
            const isUp    = change >= 0;
            const pfx     = isUp ? '+' : '';

            const priceEl = document.getElementById(coin.priceEl);
            const chgEl   = document.getElementById(coin.chgEl);
            const rowEl   = document.getElementById(coin.rowEl);
            const nbPriceEl = document.getElementById(coin.nbPriceEl);
            const nbChgEl   = document.getElementById(coin.nbChgEl);

            if (priceEl)  priceEl.textContent  = coin.fmt(coin.base);
            if (chgEl) {
                chgEl.textContent  = pfx + pct + '%';
                chgEl.className    = 'coin-change ' + (isUp ? 'up' : 'down');
            }
            if (rowEl) {
                rowEl.classList.add('flicker');
                setTimeout(() => rowEl.classList.remove('flicker'), 450);
            }
            if (nbPriceEl) nbPriceEl.textContent = coin.base > 100
                ? '$' + Math.round(coin.base).toLocaleString()
                : '$' + coin.base.toFixed(3);
            if (nbChgEl) {
                nbChgEl.textContent = pfx + pct + '%';
                nbChgEl.className = 'tick-chg ' + (isUp ? 'up' : 'down');
            }
        });
    }

    setInterval(updatePrices, 4000);

    // ============================================
    // Progress bar animations on load
    // ============================================
    setTimeout(() => {
        document.querySelectorAll('.plan-progress-bar').forEach(bar => {
            const w = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => { bar.style.width = w; }, 100);
        });
    }, 300);

})();
