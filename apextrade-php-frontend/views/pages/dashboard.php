<?php
$user      = Session::get('user') ?? [];
$firstName = e($user['first_name'] ?? $user['username'] ?? 'Investor');

// Portfolio data — ensure real data is used
if (!isset($portfolio) || empty($portfolio)) {
    // If no portfolio data, initialize with zeros and show message to user
    $balance    = 0.00;
    $invested   = 0.00;
    $profit     = 0.00;
    $pending    = 0.00;
    $dayChange  = 0.00;
    $dayChangePct = 0.00;
    $showNoDataWarning = true;
} else {
    $balance    = floatval($portfolio['total_value'] ?? 0);
    $invested   = floatval($portfolio['invested'] ?? 0);
    $profit     = floatval($portfolio['total_profit'] ?? 0);
    $pending    = floatval($portfolio['pending_withdrawal'] ?? 0);
    $dayChange  = floatval($portfolio['daily_pnl'] ?? 0);
    $dayChangePct = $balance > 0 ? ($dayChange / ($balance - $dayChange)) * 100 : 0.00;
    $showNoDataWarning = false;
}
?>

<!-- ====== NO DATA WARNING ====== -->
<?php if ($showNoDataWarning): ?>
<div class="alert alert-error" style="margin-bottom: 1.5rem;">
    <strong>Welcome to ApexTrade!</strong> Your account is ready. Make your first deposit to start investing and activate your portfolio tracking.
</div>
<?php endif; ?>

<!-- ====== PAGE HEADER ====== --><div class="dash-header">
    <div class="dash-greeting">
        <h1>Good <?= (date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening')) ?>, <?= $firstName ?> 👋</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date"><?= date('l, F j, Y') ?></span>
            <?php if ($balance > 0 && abs($dayChangePct) >= 0.01): ?>
                <span class="dash-change-badge <?= $dayChangePct >= 0 ? 'up' : 'down' ?>">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                        <polyline points="<?= $dayChangePct >= 0 ? '18 15 12 9 6 15' : '6 9 12 15 18 9' ?>"/>
                    </svg>
                    <?= $dayChangePct >= 0 ? '+' : '' ?><?= number_format($dayChangePct, 2) ?>% today
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="/wallet/deposit" class="btn btn-secondary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
            Deposit
        </a>
        <a href="/investment" class="btn btn-primary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New Investment
        </a>
    </div>
</div>

<!-- ====== STAT CARDS ====== -->
<div class="stat-cards-grid">
    <div class="dash-stat-card blue">
        <div class="dash-stat-top">
            <div class="dash-stat-icon blue">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
            </div>
            <?php if ($balance > 0 && abs($dayChangePct) >= 0.01): ?>
                <span class="dash-stat-badge <?= $dayChangePct >= 0 ? 'up' : 'down' ?>">
                    <?= $dayChangePct >= 0 ? '+' : '' ?><?= number_format($dayChangePct, 2) ?>%
                </span>
            <?php endif; ?>
        </div>
        <div class="dash-stat-label">Total Balance</div>
        <div class="dash-stat-value" id="totalBalance">$<?= number_format($balance, 2) ?></div>
    </div>

    <div class="dash-stat-card green">
        <div class="dash-stat-top">
            <div class="dash-stat-icon green">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
                </svg>
            </div>
            <?php if ($invested > 0): ?>
                <span class="dash-stat-badge up">Active</span>
            <?php endif; ?>
        </div>
        <div class="dash-stat-label">Total Invested</div>
        <div class="dash-stat-value">$<?= number_format($invested, 2) ?></div>
    </div>

    <div class="dash-stat-card gold">
        <div class="dash-stat-top">
            <div class="dash-stat-icon gold">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </div>
            <?php if ($profit > 0 && $invested > 0): ?>
                <?php $profitPct = ($profit / $invested) * 100; ?>
                <span class="dash-stat-badge up">+<?= number_format($profitPct, 1) ?>%</span>
            <?php endif; ?>
        </div>
        <div class="dash-stat-label">Total Profit</div>
        <div class="dash-stat-value" style="color: <?= $profit >= 0 ? '#10b981' : '#ef4444' ?>;">
            <?= $profit >= 0 ? '+' : '' ?>$<?= number_format($profit, 2) ?>
        </div>
    </div>

    <div class="dash-stat-card red">
        <div class="dash-stat-top">
            <div class="dash-stat-icon red">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
            </div>
            <?php if ($pending > 0): ?>
                <span class="dash-stat-badge" style="background: rgba(245,158,11,0.1); color: #f59e0b;">Pending</span>
            <?php endif; ?>
        </div>
        <div class="dash-stat-label">Pending Withdrawal</div>
        <div class="dash-stat-value">$<?= number_format($pending, 2) ?></div>
    </div>
</div>

<!-- ====== CHART + PLANS ====== -->
<div class="dash-mid-row">
    <!-- Portfolio Growth Chart -->
    <div class="chart-card">
        <div class="chart-card-header">
            <span class="chart-card-title">Portfolio Growth</span>
            <div class="chart-tabs" id="chartTabs">
                <button class="chart-tab" data-range="7d">7D</button>
                <button class="chart-tab active" data-range="1m">1M</button>
                <button class="chart-tab" data-range="3m">3M</button>
                <button class="chart-tab" data-range="all">All</button>
            </div>
        </div>
        <div class="chart-svg-wrap">
            <svg id="portfolioChart" viewBox="0 0 700 200" height="200">
                <defs>
                    <linearGradient id="chartFill" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#667eea" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="#667eea" stop-opacity="0"/>
                    </linearGradient>
                </defs>
                <!-- Grid lines -->
                <line x1="0" y1="40" x2="700" y2="40" stroke="#e5e7eb" stroke-width="1"/>
                <line x1="0" y1="80" x2="700" y2="80" stroke="#e5e7eb" stroke-width="1"/>
                <line x1="0" y1="120" x2="700" y2="120" stroke="#e5e7eb" stroke-width="1"/>
                <line x1="0" y1="160" x2="700" y2="160" stroke="#e5e7eb" stroke-width="1"/>
                <!-- Y labels -->
                <text x="8" y="44" fill="#9ca3af" font-size="10" font-family="JetBrains Mono,monospace">$26k</text>
                <text x="8" y="84" fill="#9ca3af" font-size="10" font-family="JetBrains Mono,monospace">$24k</text>
                <text x="8" y="124" fill="#9ca3af" font-size="10" font-family="JetBrains Mono,monospace">$22k</text>
                <text x="8" y="164" fill="#9ca3af" font-size="10" font-family="JetBrains Mono,monospace">$20k</text>
                <!-- Chart path (1M data) -->
                <path id="chartPath" d="M40,155 C80,150 110,145 140,135 C170,125 200,130 240,118 C280,106 310,110 350,92 C390,74 420,78 460,62 C500,46 530,55 570,42 C610,30 640,35 660,28" fill="none" stroke="#667eea" stroke-width="2.5" stroke-linecap="round"/>
                <path id="chartArea" d="M40,155 C80,150 110,145 140,135 C170,125 200,130 240,118 C280,106 310,110 350,92 C390,74 420,78 460,62 C500,46 530,55 570,42 C610,30 640,35 660,28 L660,185 L40,185 Z" fill="url(#chartFill)"/>
                <!-- Hover dot -->
                <circle id="chartDot" cx="660" cy="28" r="5" fill="#667eea" stroke="#fff" stroke-width="2"/>
                <!-- X labels -->
                <text x="30" y="198" fill="#9ca3af" font-size="10" font-family="Inter,sans-serif">Jun 1</text>
                <text x="200" y="198" fill="#9ca3af" font-size="10" font-family="Inter,sans-serif">Jun 8</text>
                <text x="380" y="198" fill="#9ca3af" font-size="10" font-family="Inter,sans-serif">Jun 15</text>
                <text x="560" y="198" fill="#9ca3af" font-size="10" font-family="Inter,sans-serif">Jun 22</text>
            </svg>
        </div>
    </div>

    <!-- Active Plans -->
    <div class="plans-card">
        <div class="plans-card-header">
            <span class="plans-card-title">Active Plans</span>
            <a href="/investment" class="view-all-link">View all →</a>
        </div>
        <?php 
        // Get active plans from portfolio data or show empty state
        $activePlans = $portfolio['active_plans'] ?? [];
        ?>
        <?php if (!empty($activePlans)): ?>
            <div class="plans-list">
                <?php foreach ($activePlans as $plan): ?>
                    <?php
                    $daysTotal = intval($plan['duration_days'] ?? 30);
                    $daysElapsed = intval($plan['days_elapsed'] ?? 0);
                    $daysLeft = max(0, $daysTotal - $daysElapsed);
                    $progress = $daysTotal > 0 ? ($daysElapsed / $daysTotal) * 100 : 0;
                    $roiMonthly = floatval($plan['roi_monthly'] ?? 0);
                    $amountInvested = floatval($plan['amount'] ?? 0);
                    ?>
                    <div class="plan-row">
                        <div class="plan-row-top">
                            <span class="plan-row-name"><?= e($plan['name'] ?? 'Investment Plan') ?></span>
                            <span class="plan-roi">+<?= number_format($roiMonthly, 1) ?>% / mo</span>
                        </div>
                        <div class="plan-row-meta">
                            <span>$<?= number_format($amountInvested, 0) ?> invested</span>
                            <span><?= $daysLeft ?> days left</span>
                        </div>
                        <div class="plan-progress">
                            <div class="plan-progress-bar" style="width: <?= number_format($progress, 1) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 3rem 1.5rem; text-align: center;">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin: 0 auto 1rem;">
                    <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1rem;">No active investment plans yet</p>
                <a href="/investment" class="btn btn-primary btn-sm">Start Investing</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ====== BOTTOM 3-COL ROW ====== -->
<div class="dash-bottom-row">

    <!-- Copy Traders -->
    <div class="copy-card">
        <div class="copy-card-header">
            <span class="copy-card-title">Copy Trading</span>
            <a href="/traders" class="view-all-link">Manage →</a>
        </div>
        <?php 
        // Get followed traders or show empty state
        $followedTraders = $topTraders ?? [];
        if (empty($followedTraders) && isset($portfolio['followed_traders'])) {
            $followedTraders = $portfolio['followed_traders'];
        }
        ?>
        <?php if (!empty($followedTraders) && is_array($followedTraders)): ?>
            <div class="copy-traders-list">
                <?php 
                $traderCount = 0;
                foreach (array_slice($followedTraders, 0, 3) as $trader): 
                    $traderCount++;
                    $initials = '';
                    if (isset($trader['first_name']) && isset($trader['last_name'])) {
                        $initials = strtoupper(substr($trader['first_name'], 0, 1) . substr($trader['last_name'], 0, 1));
                    } else if (isset($trader['username'])) {
                        $initials = strtoupper(substr($trader['username'], 0, 2));
                    } else {
                        $initials = 'T' . $traderCount;
                    }
                    $avatarClass = ['a', 'b', 'c'][$traderCount - 1] ?? 'a';
                    $traderName = e($trader['display_name'] ?? $trader['username'] ?? 'Trader');
                    $winRate = floatval($trader['win_rate'] ?? 0);
                    $monthlyReturn = floatval($trader['roi_30d'] ?? 0);
                    $followers = intval($trader['copiers_count'] ?? 0);
                    $isFollowing = boolval($trader['is_following'] ?? false);
                ?>
                    <div class="copy-trader-row">
                        <div class="copy-trader-avatar <?= $avatarClass ?>"><?= $initials ?></div>
                        <div class="copy-trader-info">
                            <div class="copy-trader-name"><?= $traderName ?></div>
                            <div class="copy-trader-meta">
                                <span class="win"><?= number_format($winRate, 1) ?>% win</span>
                                <span>·</span>
                                <span class="ret"><?= $monthlyReturn >= 0 ? '+' : '' ?><?= number_format($monthlyReturn, 1) ?>%</span>
                                <span>·</span>
                                <span><?= $followers >= 1000 ? number_format($followers / 1000, 1) . 'k' : $followers ?> followers</span>
                            </div>
                        </div>
                        <button class="toggle-btn <?= $isFollowing ? 'on' : '' ?>" 
                                data-trader="<?= e($trader['id'] ?? '') ?>" 
                                title="<?= $isFollowing ? 'Stop copying' : 'Start copying' ?>">
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 3rem 1.5rem; text-align: center;">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin: 0 auto 1rem;">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1rem;">No traders followed yet</p>
                <a href="/traders" class="btn btn-primary btn-sm">Discover Traders</a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="actions-card">
        <span class="actions-card-title">Quick Actions</span>
        <div class="quick-actions-grid">
            <button class="quick-action-btn" onclick="window.location.href='/wallet/deposit'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
                <span>Deposit</span>
            </button>
            <button class="quick-action-btn" onclick="window.location.href='/wallet'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="17 11 21 7 17 3"/><line x1="21" y1="7" x2="9" y2="7"/>
                    <polyline points="7 21 3 17 7 13"/><line x1="15" y1="17" x2="3" y2="17"/>
                </svg>
                <span>Withdraw</span>
            </button>
            <button class="quick-action-btn" onclick="window.location.href='/investment'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 1 18"/><polyline points="16 7 22 7 22 13"/>
                </svg>
                <span>Invest</span>
            </button>
            <button class="quick-action-btn" onclick="window.location.href='/traders'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                <span>Copy Trade</span>
            </button>
        </div>
    </div>

    <!-- Market Watch -->
    <div class="market-card">
        <div class="market-card-header">
            <span class="market-card-title">Market Watch</span>
            <a href="/markets" class="view-all-link">View all →</a>
        </div>
        <div class="market-list" id="marketWatchList">
            <div class="market-row" id="mw-btc">
                <div class="coin-circle coin-btc">₿</div>
                <div class="coin-info">
                    <div class="coin-name">Bitcoin</div>
                    <div class="coin-pair">BTC / USDT</div>
                </div>
                <div class="coin-price-col">
                    <span class="coin-price" id="mw-btc-price">$67,420.00</span>
                    <span class="coin-change up" id="mw-btc-chg">+2.40%</span>
                </div>
            </div>
            <div class="market-row" id="mw-eth">
                <div class="coin-circle coin-eth">Ξ</div>
                <div class="coin-info">
                    <div class="coin-name">Ethereum</div>
                    <div class="coin-pair">ETH / USDT</div>
                </div>
                <div class="coin-price-col">
                    <span class="coin-price" id="mw-eth-price">$3,521.80</span>
                    <span class="coin-change up" id="mw-eth-chg">+1.80%</span>
                </div>
            </div>
            <div class="market-row" id="mw-sol">
                <div class="coin-circle coin-sol">◎</div>
                <div class="coin-info">
                    <div class="coin-name">Solana</div>
                    <div class="coin-pair">SOL / USDT</div>
                </div>
                <div class="coin-price-col">
                    <span class="coin-price" id="mw-sol-price">$178.90</span>
                    <span class="coin-change up" id="mw-sol-chg">+3.10%</span>
                </div>
            </div>
            <div class="market-row" id="mw-bnb">
                <div class="coin-circle coin-bnb">⬡</div>
                <div class="coin-info">
                    <div class="coin-name">BNB</div>
                    <div class="coin-pair">BNB / USDT</div>
                </div>
                <div class="coin-price-col">
                    <span class="coin-price" id="mw-bnb-price">$412.30</span>
                    <span class="coin-change down" id="mw-bnb-chg">-0.50%</span>
                </div>
            </div>
            <div class="market-row" id="mw-xrp">
                <div class="coin-circle coin-xrp">✕</div>
                <div class="coin-info">
                    <div class="coin-name">XRP</div>
                    <div class="coin-pair">XRP / USDT</div>
                </div>
                <div class="coin-price-col">
                    <span class="coin-price" id="mw-xrp-price">$0.6240</span>
                    <span class="coin-change up" id="mw-xrp-chg">+0.90%</span>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- ====== TRANSACTIONS ====== -->
<div class="transactions-card">
    <div class="transactions-header">
        <span class="transactions-title">Recent Transactions</span>
        <a href="/wallet" class="view-all-link">View all →</a>
    </div>
    <?php 
    // Get recent transactions from portfolio data
    $recentTxs = $portfolio['recent_transactions'] ?? [];
    ?>
    <?php if (!empty($recentTxs) && is_array($recentTxs)): ?>
        <div style="overflow-x: auto;">
            <table class="tx-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($recentTxs, 0, 5) as $tx): 
                        $txType = strtolower($tx['type'] ?? 'transaction');
                        $txLabel = ucfirst($txType);
                        $txSub = e($tx['description'] ?? $tx['method'] ?? '');
                        $amount = floatval($tx['amount'] ?? 0);
                        $status = strtolower($tx['status'] ?? 'pending');
                        $date = date('M j, Y · H:i', strtotime($tx['created_at'] ?? 'now'));
                        
                        // Icon mapping
                        $iconClass = 'deposit';
                        $iconSvg = '<line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/>';
                        if (in_array($txType, ['withdrawal', 'withdraw'])) {
                            $iconClass = 'withdraw';
                            $iconSvg = '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>';
                        } else if (in_array($txType, ['profit', 'interest', 'return'])) {
                            $iconClass = 'profit';
                            $iconSvg = '<polyline points="22 7 13.5 15.5 8.5 10.5 1 18"/><polyline points="16 7 22 7 22 13"/>';
                        } else if (in_array($txType, ['referral', 'bonus'])) {
                            $iconClass = 'referral';
                            $iconSvg = '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>';
                        }
                        
                        // Status badge
                        $statusBadge = 'pending';
                        $statusIcon = '⏱';
                        $statusLabel = 'Pending';
                        if ($status === 'completed' || $status === 'success') {
                            $statusBadge = 'completed';
                            $statusIcon = '✓';
                            $statusLabel = 'Completed';
                        } else if ($status === 'failed' || $status === 'rejected') {
                            $statusBadge = 'failed';
                            $statusIcon = '✕';
                            $statusLabel = 'Failed';
                        }
                        
                        // Amount class
                        $amountClass = 'pending';
                        if (in_array($txType, ['withdrawal', 'withdraw', 'investment', 'invest'])) {
                            $amountClass = 'debit';
                            $amount = -abs($amount);
                        } else if ($status === 'completed') {
                            $amountClass = 'credit';
                        }
                    ?>
                        <tr>
                            <td>
                                <div class="tx-type-cell">
                                    <div class="tx-icon <?= $iconClass ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            <?= $iconSvg ?>
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="tx-type-label"><?= $txLabel ?></div>
                                        <?php if ($txSub): ?>
                                            <div class="tx-type-sub"><?= $txSub ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><span class="tx-amount <?= $amountClass ?>"><?= $amount >= 0 ? '+' : '' ?>$<?= number_format(abs($amount), 2) ?></span></td>
                            <td><span class="tx-date"><?= $date ?></span></td>
                            <td><span class="tx-badge <?= $statusBadge ?>"><?= $statusIcon ?> <?= $statusLabel ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state" style="padding: 3rem 1.5rem; text-align: center;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin: 0 auto 1rem;">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
            </svg>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 1rem;">No transactions yet</p>
            <a href="/wallet/deposit" class="btn btn-primary btn-sm">Make First Deposit</a>
        </div>
    <?php endif; ?>
</div>
