<?php
$user = Session::get('user') ?? [];
$firstName = e($user['first_name'] ?? $user['username'] ?? 'Investor');

// Get current filter/sort from params
$currentSort = $params['sort'] ?? 'roi_30d';
$currentSearch = $params['search'] ?? '';
$riskFilter = $_GET['risk'] ?? 'all';
$verifiedFilter = $_GET['verified'] ?? 'all';

// Filter traders based on selections
$filteredTraders = $traders;
if ($riskFilter !== 'all') {
    $filteredTraders = array_filter($filteredTraders, function($t) use ($riskFilter) {
        return strtolower($t['risk_level'] ?? '') === strtolower($riskFilter);
    });
}
if ($verifiedFilter === 'verified') {
    $filteredTraders = array_filter($filteredTraders, function($t) {
        return !empty($t['verified']);
    });
}
?>

<!-- ====== PAGE HEADER ====== -->
<div class="dash-header">
    <div class="dash-greeting">
        <h1>Copy Trading</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date">Follow expert traders and replicate their success</span>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="/portfolio" class="btn btn-secondary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
            My Copiers
        </a>
    </div>
</div>

<!-- ====== STATS OVERVIEW ====== -->
<div class="copy-stats-row">
    <div class="copy-stat-card">
        <div class="copy-stat-icon users">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <div class="copy-stat-content">
            <span class="copy-stat-value"><?= number_format(array_sum(array_column($traders, 'copiers_count'))) ?></span>
            <span class="copy-stat-label">Active Copiers</span>
        </div>
    </div>
    <div class="copy-stat-card">
        <div class="copy-stat-icon chart">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                <polyline points="17 6 23 6 23 12"/>
            </svg>
        </div>
        <div class="copy-stat-content">
            <span class="copy-stat-value positive">+<?= number_format(array_sum(array_column($traders, 'roi_30d')) / count($traders), 1) ?>%</span>
            <span class="copy-stat-label">Avg. 30d Return</span>
        </div>
    </div>
    <div class="copy-stat-card">
        <div class="copy-stat-icon wallet">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                <line x1="1" y1="10" x2="23" y2="10"/>
            </svg>
        </div>
        <div class="copy-stat-content">
            <span class="copy-stat-value">$<?= number_format(array_sum(array_column($traders, 'aum')) / 1000000, 1) ?>M</span>
            <span class="copy-stat-label">Total AUM</span>
        </div>
    </div>
    <div class="copy-stat-card">
        <div class="copy-stat-icon shield">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
        </div>
        <div class="copy-stat-content">
            <span class="copy-stat-value"><?= round(array_sum(array_column($traders, 'win_rate')) / count($traders)) ?>%</span>
            <span class="copy-stat-label">Avg. Win Rate</span>
        </div>
    </div>
</div>

<!-- ====== FILTERS & SEARCH ====== -->
<div class="traders-filters">
    <form method="GET" action="/traders" class="traders-search">
        <div class="search-input-wrap">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <input 
                type="text" 
                id="trader-search"
                name="search" 
                placeholder="Search traders..." 
                value="<?= e($currentSearch) ?>"
                class="search-input"
                aria-label="Search traders by name or username"
            >
        </div>
        <button type="submit" class="btn btn-primary" aria-label="Search">Search</button>
    </form>
    
    <div class="filter-group">
        <select id="risk-filter" name="risk" class="filter-select" aria-label="Filter by risk level">
            <option value="" <?= $riskFilter === 'all' ? 'selected' : '' ?>>All Risk Levels</option>
            <option value="low" <?= $riskFilter === 'low' ? 'selected' : '' ?>>Low Risk</option>
            <option value="medium" <?= $riskFilter === 'medium' ? 'selected' : '' ?>>Medium Risk</option>
            <option value="high" <?= $riskFilter === 'high' ? 'selected' : '' ?>>High Risk</option>
        </select>
        
        <select id="sort-select" name="sort" class="filter-select" aria-label="Sort traders by">
            <option value="roi_30d" <?= $currentSort === 'roi_30d' ? 'selected' : '' ?>>Best ROI (30d)</option>
            <option value="roi_1y" <?= $currentSort === 'roi_1y' ? 'selected' : '' ?>>Best ROI (1Y)</option>
            <option value="aum" <?= $currentSort === 'aum' ? 'selected' : '' ?>>Most AUM</option>
            <option value="win_rate" <?= $currentSort === 'win_rate' ? 'selected' : '' ?>>Highest Win Rate</option>
            <option value="copiers_count" <?= $currentSort === 'copiers_count' ? 'selected' : '' ?>>Most Copiers</option>
        </select>
        
        <?php if ($currentSearch || $riskFilter !== 'all'): ?>
        <button id="clear-filters" class="btn btn-secondary" aria-label="Clear all filters">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
            Clear Filters
        </button>
        <?php endif; ?>
    </div>
</div>

<!-- ====== FILTER STATUS & RESULT COUNT ====== -->
<?php if ($currentSearch || $riskFilter !== 'all'): ?>
<div class="filter-status">
    <div class="filter-chips">
        <?php if ($currentSearch): ?>
        <div class="filter-chip">
            <span>Search: "<?= e($currentSearch) ?>"</span>
            <button class="chip-remove" onclick="window.location.href='<?= url('traders') . '?' . http_build_query(array_filter(['sort' => $currentSort, 'risk' => $riskFilter !== 'all' ? $riskFilter : ''])) ?>'" aria-label="Remove search filter">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <?php endif; ?>
        <?php if ($riskFilter !== 'all'): ?>
        <div class="filter-chip">
            <span>Risk: <?= ucfirst(e($riskFilter)) ?></span>
            <button class="chip-remove" onclick="window.location.href='<?= url('traders') . '?' . http_build_query(array_filter(['sort' => $currentSort, 'search' => $currentSearch])) ?>'" aria-label="Remove risk filter">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>
        <?php endif; ?>
    </div>
    <div class="result-count-display">
        <span id="result-count"><?= count($filteredTraders) ?> trader<?= count($filteredTraders) !== 1 ? 's' : '' ?></span>
    </div>
</div>
<?php endif; ?>

<!-- ====== TOP PERFORMERS (Featured) ====== -->
<?php 
$topTraders = array_slice($filteredTraders, 0, 3);
if (!empty($topTraders) && $currentSearch === '' && $riskFilter === 'all'): ?>
<div class="featured-traders">
    <h2 class="section-title">Featured Traders</h2>
    <div class="traders-featured-grid">
        <?php foreach ($topTraders as $index => $trader): ?>
            <?php 
            $isProfitable = ($trader['roi_30d'] ?? 0) >= 0;
            $avatarUrl = $trader['avatar'] ?? null;
            ?>
            <div class="trader-card-featured" 
                 data-trader-id="<?= e($trader['id']) ?>"
                 data-trader-name="<?= e($trader['display_name'] ?? $trader['username']) ?>"
                 data-trader-username="<?= e($trader['username']) ?>"
                 data-trader-roi="<?= e($trader['roi_30d']) ?>"
                 data-trader-winrate="<?= e($trader['win_rate']) ?>"
                 data-trader-risk="<?= e($trader['risk_level'] ?? 'Medium') ?>"
                 data-trader-avatar="<?= e($avatarUrl) ?>">
                <?php if (!empty($trader['performance_grade'])): ?>
                    <div class="performance-badge">Grade <?= e($trader['performance_grade']) ?></div>
                <?php endif; ?>
                
                <div class="trader-card-header">
                    <?php if ($avatarUrl): ?>
                        <img src="<?= e($avatarUrl) ?>" 
                             alt="<?= e($trader['display_name']) ?>" 
                             class="trader-avatar-photo"
                             referrerpolicy="no-referrer"
                             crossorigin="anonymous"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                             loading="lazy">
                        <div class="trader-avatar-placeholder" style="display:none;">
                            <?= strtoupper(substr($trader['first_name'] ?? $trader['display_name'], 0, 1)) ?>
                        </div>
                    <?php else: ?>
                        <div class="trader-avatar-placeholder">
                            <?= strtoupper(substr($trader['first_name'] ?? $trader['display_name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div class="trader-card-title">
                        <h3><?= e($trader['display_name'] ?? $trader['username']) ?></h3>
                        <span class="trader-location">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                            </svg>
                            <?= e($trader['location'] ?? '') ?>
                        </span>
                    </div>
                </div>
                
                <p class="trader-bio"><?= e($trader['bio'] ?? '') ?></p>
                
                <!-- Primary Metric - 30d ROI (Prominent) -->
                <div class="primary-metric-box">
                    <span class="primary-metric-label">30-Day Performance</span>
                    <span class="primary-metric-value <?= $isProfitable ? 'positive' : 'negative' ?>">
                        <?= $trader['roi_30d'] >= 0 ? '+' : '' ?><?= number_format($trader['roi_30d'], 1) ?>%
                    </span>
                </div>
                
                <!-- Secondary Performance Metrics -->
                <div class="trader-card-stats">
                    <div class="stat-box">
                        <span class="stat-box-value <?= ($trader['roi_7d'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                            <?= ($trader['roi_7d'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_7d'] ?? 0, 1) ?>%
                        </span>
                        <span class="stat-box-label">7d ROI</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-box-value <?= ($trader['roi_90d'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                            <?= ($trader['roi_90d'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_90d'] ?? 0, 1) ?>%
                        </span>
                        <span class="stat-box-label">90d ROI</span>
                    </div>
                    <div class="stat-box">
                        <span class="stat-box-value <?= ($trader['roi_1y'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                            <?= ($trader['roi_1y'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_1y'] ?? 0, 1) ?>%
                        </span>
                        <span class="stat-box-label">1y ROI</span>
                    </div>
                </div>
                
                <!-- Social Proof & Additional Stats -->
                <div class="social-proof-stats">
                    <div class="proof-stat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        </svg>
                        <span class="proof-value"><?= number_format($trader['copiers_count']) ?></span>
                        <span class="proof-label">Copiers</span>
                    </div>
                    <div class="proof-stat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span class="proof-value"><?= number_format($trader['win_rate'], 0) ?>%</span>
                        <span class="proof-label">Win Rate</span>
                    </div>
                    <div class="proof-stat">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="12" y1="1" x2="12" y2="23"/><polyline points="17 6 12 1 7 6"/><polyline points="7 18 12 23 17 18"/>
                        </svg>
                        <span class="proof-value"><?= number_format($trader['total_trades'] ?? 0) ?></span>
                        <span class="proof-label">Trades</span>
                    </div>
                </div>
                
                <?php if (!empty($trader['returns'])): ?>
                <div class="trader-sparkline" style="margin: 1rem 0;">
                    <div data-sparkline='<?= json_encode($trader['returns']) ?>' 
                         data-width="200" 
                         data-height="60"></div>
                </div>
                <?php endif; ?>
                
                <!-- Risk Level & Verification Badges -->
                <div class="trader-badges">
                    <div class="risk-indicator risk-<?= strtolower($trader['risk_level'] ?? 'medium') ?>">
                        <span class="risk-dot"></span>
                        <?= e($trader['risk_level'] ?? 'Medium') ?> Risk
                    </div>
                    <?php if (!empty($trader['verified'])): ?>
                    <div class="verification-badge verified">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Verified
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="trader-card-actions">
                    <a href="<?= url('traders/' . e($trader['id'])) ?>" class="btn btn-secondary" aria-label="View <?= e($trader['display_name'] ?? $trader['username']) ?> profile">View Profile</a>
                    <button class="btn btn-primary copy-btn" data-trader="<?= e($trader['id']) ?>" data-name="<?= e($trader['display_name'] ?? $trader['username']) ?>" aria-label="Copy trade <?= e($trader['display_name'] ?? $trader['username']) ?>">
                        Copy Trade
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ====== ALL TRADERS ====== -->
<div class="all-traders-section">
    <h2 class="section-title"><?= $currentSearch || $riskFilter !== 'all' ? 'Filtered Results' : 'All Expert Traders' ?></h2>
    
    <?php if (!empty($filteredTraders)): ?>
        <div class="traders-grid">
            <?php foreach ($filteredTraders as $trader): ?>
                <?php 
                $isProfitable = ($trader['roi_30d'] ?? 0) >= 0;
                $avatarUrl = $trader['avatar'] ?? null;
                ?>
                <div class="trader-card" 
                     data-trader-id="<?= e($trader['id']) ?>"
                     data-trader-name="<?= e($trader['display_name'] ?? $trader['username']) ?>"
                     data-trader-username="<?= e($trader['username']) ?>"
                     data-trader-roi="<?= e($trader['roi_30d']) ?>"
                     data-trader-winrate="<?= e($trader['win_rate']) ?>"
                     data-trader-risk="<?= e($trader['risk_level'] ?? 'Medium') ?>"
                     data-trader-avatar="<?= e($avatarUrl) ?>">
                    <div class="trader-card-header">
                        <?php if ($avatarUrl): ?>
                            <img src="<?= e($avatarUrl) ?>" 
                                 alt="<?= e($trader['display_name']) ?>" 
                                 class="trader-avatar-small"
                                 referrerpolicy="no-referrer"
                                 crossorigin="anonymous"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                 loading="lazy">
                            <div class="trader-avatar avatar-simple" style="display:none;">
                                <?= strtoupper(substr($trader['first_name'] ?? $trader['display_name'], 0, 1)) ?>
                            </div>
                        <?php else: ?>
                            <div class="trader-avatar avatar-simple">
                                <?= strtoupper(substr($trader['first_name'] ?? $trader['display_name'], 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                        <div class="trader-card-title">
                            <h4><?= e($trader['display_name'] ?? $trader['username']) ?></h4>
                            <span class="trader-username">@<?= e($trader['username']) ?></span>
                        </div>
                        <?php if (!empty($trader['performance_grade'])): ?>
                            <span class="grade-badge"><?= e($trader['performance_grade']) ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Primary Metric - 30d ROI -->
                    <div class="primary-metric-compact">
                        <span class="compact-metric-label">30-Day ROI</span>
                        <span class="compact-metric-value <?= $isProfitable ? 'positive' : 'negative' ?>">
                            <?= $trader['roi_30d'] >= 0 ? '+' : '' ?><?= number_format($trader['roi_30d'], 1) ?>%
                        </span>
                    </div>
                    
                    <!-- Secondary Performance Metrics -->
                    <div class="trader-mini-stats">
                        <div class="mini-stat">
                            <span class="mini-stat-value <?= ($trader['roi_7d'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                                <?= ($trader['roi_7d'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_7d'] ?? 0, 1) ?>%
                            </span>
                            <span class="mini-stat-label">7d</span>
                        </div>
                        <div class="mini-stat">
                            <span class="mini-stat-value <?= ($trader['roi_90d'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                                <?= ($trader['roi_90d'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_90d'] ?? 0, 1) ?>%
                            </span>
                            <span class="mini-stat-label">90d</span>
                        </div>
                        <div class="mini-stat">
                            <span class="mini-stat-value <?= ($trader['roi_1y'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                                <?= ($trader['roi_1y'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_1y'] ?? 0, 1) ?>%
                            </span>
                            <span class="mini-stat-label">1y</span>
                        </div>
                    </div>
                    
                    <!-- Social Proof Compact -->
                    <div class="social-proof-compact">
                        <div class="proof-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                            </svg>
                            <span><?= number_format($trader['copiers_count']) ?> copiers</span>
                        </div>
                        <div class="proof-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span><?= number_format($trader['win_rate'], 0) ?>% win rate</span>
                        </div>
                    </div>
                    
                    <!-- Risk Level & Verification Badges -->
                    <div class="trader-badges-compact">
                        <div class="risk-indicator-small risk-<?= strtolower($trader['risk_level'] ?? 'medium') ?>">
                            <span class="risk-dot"></span>
                            <?= e($trader['risk_level'] ?? 'Medium') ?>
                        </div>
                        <?php if (!empty($trader['verified'])): ?>
                        <div class="verification-badge-small verified">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Verified
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($trader['returns'])): ?>
                    <div class="trader-sparkline-small" style="margin: 0.75rem 0;">
                        <div data-sparkline='<?= json_encode($trader['returns']) ?>' 
                             data-width="140" 
                             data-height="45"></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="trader-card-actions">
                        <a href="<?= url('traders/' . e($trader['id'])) ?>" class="btn btn-secondary btn-sm">View</a>
                        <button class="btn btn-primary btn-sm copy-btn" data-trader="<?= e($trader['id']) ?>" data-name="<?= e($trader['display_name'] ?? $trader['username']) ?>">Copy</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-traders">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
            <p>No traders match your filters</p>
            <button onclick="window.location.href='/traders'" class="btn btn-secondary">Clear Filters</button>
        </div>
    <?php endif; ?>
</div>

<!-- ====== COPY MODAL ====== -->
<div class="copy-modal-overlay" id="copyModal">
    <div class="copy-modal">
        <div class="copy-modal-header">
            <h3>Copy Trader</h3>
            <button class="modal-close" aria-label="Close modal">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
        <div class="copy-modal-body">
            <div class="modal-trader-info">
                <img id="modal-trader-avatar" src="" alt="Trader" class="modal-trader-avatar" style="width: 48px; height: 48px; border-radius: 50%; margin-bottom: 0.5rem;">
                <h4 id="modal-trader-name">Trader Name</h4>
                <span id="modal-trader-username" class="modal-trader-username">@username</span>
            </div>
            
            <div class="modal-trader-stats">
                <div class="modal-stat">
                    <span class="modal-stat-label">30d ROI</span>
                    <span id="modal-trader-roi" class="modal-stat-value positive">+0%</span>
                </div>
                <div class="modal-stat">
                    <span class="modal-stat-label">Win Rate</span>
                    <span id="modal-trader-winrate" class="modal-stat-value">0%</span>
                </div>
                <div class="modal-stat">
                    <span class="modal-stat-label">Risk Level</span>
                    <span id="modal-trader-risk" class="modal-stat-value">Medium</span>
                </div>
            </div>
            
            <div class="copy-form-group">
                <label for="copy-amount">Investment Amount ($)</label>
                <input type="number" id="copy-amount" min="100" step="1" value="500" class="form-input">
                <span class="input-hint">Minimum: $100</span>
                <span id="amount-error" class="error-message"></span>
            </div>
            
            <div class="copy-form-group">
                <label for="copy-mode">Copy Mode</label>
                <select id="copy-mode" class="form-select">
                    <option value="smart">Smart Copy (Auto-adjust)</option>
                    <option value="fixed">Fixed Amount</option>
                </select>
                <span id="mode-description" class="input-hint">Automatically adjusts position sizes based on your balance and risk tolerance.</span>
            </div>
            
            <div class="copy-summary">
                <div class="summary-row">
                    <span>Projected Monthly Return (30d)</span>
                    <span id="projected-roi" class="positive">+$0.00</span>
                </div>
                <div class="summary-row">
                    <span>Projected Total</span>
                    <span id="projected-total">$500.00</span>
                </div>
            </div>
        </div>
        <div class="copy-modal-footer">
            <button class="btn btn-secondary btn-cancel-copy">Cancel</button>
            <button class="btn btn-primary btn-confirm-copy">Confirm Copy</button>
        </div>
    </div>
</div>

<style>
/* Stats Overview */
.copy-stats-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.25rem;
    margin-bottom: 2rem;
}

.copy-stat-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.copy-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: rgba(102,126,234,0.12);
    color: #667eea;
    display: flex;
    align-items: center;
    justify-content: center;
}

.copy-stat-icon.users { background: rgba(59,130,246,0.12); color: #3b82f6; }
.copy-stat-icon.chart { background: rgba(16,185,129,0.12); color: #10b981; }
.copy-stat-icon.wallet { background: rgba(245,158,11,0.12); color: #f59e0b; }
.copy-stat-icon.shield { background: rgba(139,92,246,0.12); color: #8b5cf6; }

.copy-stat-value.positive { color: #10b981; }

.copy-stat-content { display: flex; flex-direction: column; }
.copy-stat-value { font-family: 'JetBrains Mono', monospace; font-size: 1.5rem; font-weight: 700; color: var(--text-primary); }
.copy-stat-label { font-size: 0.8rem; color: var(--text-muted); }

/* Filters */
.traders-filters {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin-bottom: 2rem;
    flex-wrap: wrap;
}

.traders-search {
    display: flex;
    gap: 0.75rem;
    flex: 1;
    max-width: 400px;
}

.search-input-wrap {
    flex: 1;
    position: relative;
}

.search-input-wrap svg {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
}

.search-input {
    width: 100%;
    padding: 0.75rem 0.75rem 0.75rem 2.5rem;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    background: var(--bg-card);
    color: var(--text-primary);
    font-size: 0.875rem;
}

.search-input:focus {
    outline: none;
    border-color: var(--primary);
}

.filter-group { display: flex; gap: 0.75rem; }

.filter-select {
    padding: 0.75rem 1rem;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    background: var(--bg-card);
    color: var(--text-primary);
    font-size: 0.875rem;
    cursor: pointer;
}

/* Section Title */
.section-title {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1.5rem;
}

/* Featured Traders */
.featured-traders { margin-bottom: 3rem; }

.traders-featured-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
}

.trader-card-featured {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 1.75rem;
    position: relative;
    transition: all 0.25s;
}

.trader-card-featured:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.1);
    border-color: var(--primary);
}

.performance-badge {
    position: absolute;
    top: -10px;
    right: 1rem;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 0.3rem 0.75rem;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 700;
    box-shadow: 0 4px 10px rgba(16,185,129,0.3);
}

.grade-badge {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    background: linear-gradient(135deg, #10b981, #059669);
    color: white;
    padding: 0.2rem 0.5rem;
    border-radius: 8px;
    font-size: 0.65rem;
    font-weight: 700;
}

.trader-card-header {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1rem;
}

.trader-avatar-photo, .trader-avatar-small {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--bg-card);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.trader-avatar-small {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
}

.trader-avatar-placeholder {
    width: 56px;
    height: 56px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 800;
    font-size: 1.25rem;
    color: white;
    position: relative;
    background: linear-gradient(135deg, #667eea, #764ba2);
}

.trader-avatar-simple {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 0.9rem;
    color: white;
    background: linear-gradient(135deg, #667eea, #764ba2);
    flex-shrink: 0;
}

.avatar-purple { background: linear-gradient(135deg, #667eea, #764ba2); }
.avatar-green { background: linear-gradient(135deg, #10b981, #059669); }
.avatar-gold { background: linear-gradient(135deg, #f59e0b, #d97706); }
.avatar-blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); }

.verified-check {
    position: absolute;
    bottom: -2px;
    right: -2px;
    width: 18px;
    height: 18px;
    background: #3b82f6;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 0.65rem;
    font-weight: bold;
    border: 2px solid var(--bg-card);
}

.verified-check.small {
    width: 14px;
    height: 14px;
    font-size: 0.5rem;
}

.trader-card-title h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.15rem;
}

.trader-username {
    font-size: 0.8rem;
    color: var(--text-muted);
}

.trader-bio {
    font-size: 0.85rem;
    color: var(--text-secondary);
    line-height: 1.5;
    margin-bottom: 1.25rem;
}

.trader-card-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 1.25rem;
    padding: 1rem 0;
    border-top: 1px solid var(--border-light);
    border-bottom: 1px solid var(--border-light);
}

.stat-box { text-align: center; }
.stat-box-value {
    display: block;
    font-family: 'JetBrains Mono', monospace;
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--text-primary);
}
.stat-box-value.positive { color: #10b981; }
.stat-box-value.negative { color: #ef4444; }
.stat-box-label {
    font-size: 0.7rem;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.risk-indicator {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    margin-bottom: 1.25rem;
}

.risk-indicator.risk-low { background: rgba(16,185,129,0.1); color: #10b981; }
.risk-indicator.risk-medium { background: rgba(245,158,11,0.1); color: #f59e0b; }
.risk-indicator.risk-medium-high { background: rgba(249,115,22,0.1); color: #f97316; }
.risk-indicator.risk-high { background: rgba(239,68,68,0.1); color: #ef4444; }
.risk-indicator.risk-very-high { background: rgba(220,38,38,0.1); color: #dc2626; }

.risk-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.trader-card-actions {
    display: flex;
    gap: 0.75rem;
}

.trader-card-actions .btn { flex: 1; }

/* All Traders Grid */
.traders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.25rem;
}

.trader-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.25rem;
    transition: all 0.2s;
}

.trader-card:hover {
    border-color: var(--primary);
    transform: translateY(-2px);
}

.trader-card .trader-card-header {
    margin-bottom: 1rem;
}

.trader-card .trader-avatar {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    font-size: 0.9rem;
}

.trader-card .trader-card-title h4 {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text-primary);
}

.pro-badge-small {
    position: absolute;
    top: 0.75rem;
    right: 0.75rem;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: white;
    padding: 0.15rem 0.4rem;
    border-radius: 10px;
    font-size: 0.55rem;
    font-weight: 700;
    text-transform: uppercase;
}

.trader-mini-stats {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    border-top: 1px solid var(--border-light);
    border-bottom: 1px solid var(--border-light);
    margin-bottom: 1rem;
}

.mini-stat { text-align: center; }
.mini-stat-value {
    display: block;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text-primary);
}
.mini-stat-value.positive { color: #10b981; }
.mini-stat-value.negative { color: #ef4444; }
.mini-stat-label {
    font-size: 0.65rem;
    color: var(--text-muted);
    text-transform: uppercase;
}

.trader-card .trader-card-actions {
    display: flex;
    gap: 0.5rem;
}

/* No Results */
.no-traders {
    text-align: center;
    padding: 4rem 2rem;
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
}

.no-traders svg {
    color: var(--text-muted);
    margin-bottom: 1.5rem;
}

.no-traders p {
    color: var(--text-muted);
    margin-bottom: 1.5rem;
}

/* Modal */
.copy-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.copy-modal-overlay.active { display: flex; }

.copy-modal {
    background: var(--bg-card);
    border-radius: 16px;
    width: 100%;
    max-width: 420px;
    margin: 1rem;
    animation: modalSlide 0.3s ease;
}

@keyframes modalSlide {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

.copy-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid var(--border);
}

.copy-modal-header h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
}

.modal-close {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    border: none;
    background: var(--bg-secondary);
    color: var(--text-secondary);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.copy-modal-body { padding: 1.5rem; }
.copy-modal-body p { margin-bottom: 1.5rem; color: var(--text-secondary); }

.copy-form-group { margin-bottom: 1.25rem; }
.copy-form-group label {
    display: block;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.form-input, .form-select {
    width: 100%;
    padding: 0.75rem;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg-secondary);
    color: var(--text-primary);
    font-size: 0.9rem;
}

.input-hint {
    font-size: 0.75rem;
    color: var(--text-muted);
    margin-top: 0.35rem;
    display: block;
}

.copy-summary {
    background: var(--bg-secondary);
    border-radius: 10px;
    padding: 1rem;
    margin-top: 1.5rem;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    font-size: 0.875rem;
}

.summary-row .positive { color: #10b981; font-weight: 600; }

.copy-modal-footer {
    display: flex;
    gap: 0.75rem;
    padding: 1.5rem;
    border-top: 1px solid var(--border);
}

.copy-modal-footer .btn { flex: 1; }

/* Responsive */
@media (max-width: 1200px) {
    .traders-featured-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 900px) {
    .copy-stats-row { grid-template-columns: repeat(2, 1fr); }
    .traders-featured-grid { grid-template-columns: 1fr; }
    .traders-filters { flex-direction: column; align-items: stretch; }
    .traders-search { max-width: 100%; }
    .filter-group { flex-wrap: wrap; }
}

@media (max-width: 600px) {
    .copy-stats-row { grid-template-columns: 1fr; }
    .traders-grid { grid-template-columns: 1fr; }
}
</style>

<!-- Sparkline Charts -->
<script src="<?= asset('assets/js/sparkline.js') ?>"></script>

<!-- Traders Interactive Features -->
<script src="<?= asset('assets/js/traders.js') ?>"></script>

<!-- Initialize Traders Data -->
<script>
// Make trader data available to JavaScript
window.TRADERS_DATA = <?= json_encode(array_column($traders, null, 'id')) ?>;
</script>

<script>
// Filter functions
function applyFilter(param, value) {
    const url = new URL(window.location);
    url.searchParams.set(param, value);
    url.searchParams.set('page', '1');
    window.location = url.toString();
}

// Copy modal functions
const selectedTrader = { id: null, name: '', roi: 0 };

document.querySelectorAll('.copy-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const traders = <?= json_encode(array_column($traders, null, 'id')) ?>;
        const traderId = btn.dataset.trader;
        const trader = traders[traderId];
        
        if (trader) {
            selectedTrader.id = traderId;
            selectedTrader.name = btn.dataset.name;
            selectedTrader.roi = parseFloat(trader.roi_30d) || 0;
            
            document.getElementById('modalTraderName').textContent = selectedTrader.name;
            document.getElementById('modalTraderRoi').textContent = (selectedTrader.roi >= 0 ? '+' : '') + selectedTrader.roi.toFixed(1) + '%';
            document.getElementById('modalTraderRoi').className = selectedTrader.roi >= 0 ? 'positive' : '';
            
            document.getElementById('copyModal').classList.add('active');
        }
    });
});

function closeCopyModal() {
    document.getElementById('copyModal').classList.remove('active');
}

document.getElementById('copyAmount').addEventListener('input', function() {
    const amount = parseFloat(this.value) || 0;
    const estimated = (amount * selectedTrader.roi / 100);
    document.getElementById('modalEstimatedReturn').textContent = (estimated >= 0 ? '+' : '') + '$' + estimated.toFixed(2);
});

function confirmCopy() {
    const amount = document.getElementById('copyAmount').value;
    const mode = document.getElementById('copyMode').value;
    
    // API call would go here
    alert(`Copy request sent!\n\nTrader: ${selectedTrader.name}\nAmount: $${amount}\nMode: ${mode}\n\nNote: This is a demo - API integration pending.`);
    closeCopyModal();
}

// Close modal on overlay click
document.getElementById('copyModal').addEventListener('click', function(e) {
    if (e.target === this) closeCopyModal();
});
</script>