<div class="investment-page">
    <!-- Investment Header -->
    <section class="section">
        <div class="section-header">
            <h2 style="display: flex; align-items: center; gap: 0.75rem;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="12" y1="20" x2="12" y2="10"/>
                    <line x1="18" y1="20" x2="18" y2="4"/>
                    <line x1="6" y1="20" x2="6" y2="16"/>
                </svg>
                Invest
            </h2>
        </div>
        <div class="filter-tabs" style="margin-top: 1rem;">
            <a href="/investment" class="filter-tab <?= $_SERVER['REQUEST_URI'] === '/investment' ? 'active' : '' ?>">All</a>
            <a href="/investment/staking" class="filter-tab <?= $_SERVER['REQUEST_URI'] === '/investment/staking' ? 'active' : '' ?>">Staking</a>
            <a href="/investment/dca" class="filter-tab <?= $_SERVER['REQUEST_URI'] === '/investment/dca' ? 'active' : '' ?>">DCA</a>
            <a href="/investment/baskets" class="filter-tab <?= $_SERVER['REQUEST_URI'] === '/investment/baskets' ? 'active' : '' ?>">Baskets</a>
        </div>
    </section>

    <!-- Staking Plans -->
    <section class="section">
        <div class="section-header">
            <h3 style="font-size: 1.25rem;">Staking Plans</h3>
            <a href="/investment/staking" class="btn btn-secondary btn-sm">View All</a>
        </div>
        <?php if (!empty($stakingPlans)): ?>
            <div class="trader-grid">
                <?php foreach ($stakingPlans as $plan): ?>
                    <div class="trader-card">
                        <div class="trader-header">
                            <div class="trader-avatar-placeholder">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                                    <polyline points="17 6 23 6 23 12"/>
                                </svg>
                            </div>
                            <div>
                                <h4><?= e($plan['name'] ?? 'Unknown Plan') ?></h4>
                                <span class="text-small"><?= e($plan['type'] ?? 'Fixed') ?></span>
                            </div>
                        </div>
                        <div class="trader-stats">
                            <div class="stat">
                                <span class="stat-label">APY</span>
                                <span class="stat-value positive"><?= number_format($plan['apy'] ?? 0, 2) ?>%</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Duration</span>
                                <span class="stat-value"><?= isset($plan['duration_days']) ? $plan['duration_days'] . ' Days' : 'Flexible' ?></span>
                            </div>
                        </div>
                        <a href="/investment/staking" class="btn btn-primary" style="width: 100%;">Stake Now</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">💹</div>
                <p style="font-size: 1.0625rem;">No staking plans available</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Thematic Baskets -->
    <section class="section">
        <div class="section-header">
            <h3 style="font-size: 1.25rem;">Thematic Baskets</h3>
        </div>
        <?php if (!empty($baskets)): ?>
            <div class="trader-grid">
                <?php foreach ($baskets as $basket): ?>
                    <div class="trader-card">
                        <div class="trader-header">
                            <div class="trader-avatar-placeholder" style="background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%);">
                                📦
                            </div>
                            <div>
                                <h4><?= e($basket['name'] ?? 'Unknown Basket') ?></h4>
                                <span class="text-small"><?= e($basket['description'] ?? '') ?></span>
                            </div>
                        </div>
                        <div class="trader-stats">
                            <div class="stat">
                                <span class="stat-label">Min. Investment</span>
                                <span class="stat-value">$<?= number_format($basket['min_investment'] ?? 0, 2) ?></span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Management Fee</span>
                                <span class="stat-value"><?= number_format($basket['management_fee'] ?? 0, 2) ?>%</span>
                            </div>
                        </div>
                        <button class="btn btn-primary" style="width: 100%;" disabled>Coming Soon</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">📦</div>
                <p style="font-size: 1.0625rem;">No baskets available</p>
            </div>
        <?php endif; ?>
    </section>
</div>
