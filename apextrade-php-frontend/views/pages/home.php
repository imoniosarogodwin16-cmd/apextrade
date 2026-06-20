<div class="home-page">
    <!-- Welcome Hero -->
    <section class="section" style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.05) 100%); border: 1px solid rgba(102, 126, 234, 0.15);">
        <div style="text-align: center; padding: 1rem 0;">
            <div style="display: flex; justify-content: center; margin-bottom: 1.5rem;">
                <div style="width: 80px; height: 80px; border-radius: 20px; background: var(--primary-gradient); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: white; box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);">
                    👋
                </div>
            </div>
            <h1 style="margin-bottom: 0.75rem; font-size: 2.5rem;">Welcome back!</h1>
            <p style="font-size: 1.125rem; color: var(--text-secondary); max-width: 520px; margin: 0 auto 2rem; line-height: 1.7;">
                Ready to explore top traders and grow your crypto portfolio today?
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="/traders" class="btn btn-primary btn-lg" style="gap: 0.5rem;">
                    <span>🔍</span> Discover Traders
                </a>
                <a href="/portfolio" class="btn btn-secondary btn-lg" style="gap: 0.5rem;">
                    <span>💼</span> View Portfolio
                </a>
            </div>
        </div>
    </section>

    <!-- Quick Actions -->
    <div class="stats-grid" style="margin-bottom: 2.5rem;">
        <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='/traders'">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 1.75rem; color: white;">
                    🤝
                </div>
            </div>
            <span class="stat-label" style="font-size: 0.875rem;">Find Traders</span>
            <span class="stat-value" style="font-size: 1.5rem;">Explore</span>
        </div>
        <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='/portfolio'">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); display: flex; align-items: center; justify-content: center; color: white;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="12" y1="20" x2="12" y2="10"/>
                        <line x1="18" y1="20" x2="18" y2="4"/>
                        <line x1="6" y1="20" x2="6" y2="16"/>
                    </svg>
                </div>
            </div>
            <span class="stat-label" style="font-size: 0.875rem;">Your Portfolio</span>
            <span class="stat-value" style="font-size: 1.5rem;">Manage</span>
        </div>
        <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='/markets'">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); display: flex; align-items: center; justify-content: center; color: white;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                        <polyline points="17 6 23 6 23 12"/>
                    </svg>
                </div>
            </div>
            <span class="stat-label" style="font-size: 0.875rem;">Market Data</span>
            <span class="stat-value" style="font-size: 1.5rem;">Check</span>
        </div>
        <div class="stat-card" style="cursor: pointer;" onclick="window.location.href='/dashboard'">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); display: flex; align-items: center; justify-content: center; color: white;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/>
                        <polyline points="17 18 23 18 23 12"/>
                    </svg>
                </div>
            </div>
            <span class="stat-label" style="font-size: 0.875rem;">Dashboard</span>
            <span class="stat-value" style="font-size: 1.5rem;">View</span>
        </div>
    </div>

    <!-- Portfolio Overview -->
    <section class="section">
        <div class="section-header">
            <h2 style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.5rem;">💼</span> Your Portfolio
            </h2>
            <a href="/portfolio" class="btn btn-secondary btn-sm">
                Manage Portfolio
            </a>
        </div>
        <?php if ($portfolio): ?>
            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
                <div class="stat-card">
                    <span class="stat-label">Total Value</span>
                    <span class="stat-value">$<?= number_format($portfolio['total_value'], 2) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Daily P&L</span>
                    <span class="stat-value <?= $portfolio['daily_pnl'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $portfolio['daily_pnl'] >= 0 ? '+' : '' ?>$<?= number_format($portfolio['daily_pnl'], 2) ?>
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Active Copies</span>
                    <span class="stat-value"><?= count($portfolio['copies'] ?? []) ?></span>
                </div>
            </div>
        <?php else: ?>
            <div class="no-data" style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">📭</div>
                <p style="font-size: 1.0625rem;">Start copying traders to build your portfolio</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Top Traders -->
    <section class="section">
        <div class="section-header">
            <h2 style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.5rem;">⭐</span> Trending Traders
            </h2>
            <a href="/traders" class="btn btn-secondary btn-sm">
                See All Traders
            </a>
        </div>
        <?php if (!empty($topTraders)): ?>
            <div class="trader-grid">
                <?php foreach ($topTraders as $trader): ?>
                    <?php View::component('trader-card', ['trader' => $trader]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data" style="text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">👤</div>
                <p style="font-size: 1.0625rem;">No traders available at the moment</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- How It Works -->
    <section class="section" style="background: linear-gradient(135deg, #f9fafb 0%, #ffffff 100%);">
        <div class="section-header" style="flex-direction: column; align-items: center; text-align: center;">
            <h2 style="margin-bottom: 0.75rem;">How It Works</h2>
            <p style="color: var(--text-secondary); font-size: 1.125rem;">Three simple steps to get started</p>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 2rem;">
            <div style="text-align: center; padding: 1.5rem;">
                <div style="width: 64px; height: 64px; border-radius: 16px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; box-shadow: 0 8px 24px rgba(102, 126, 234, 0.35);">
                    1
                </div>
                <h3 style="margin-bottom: 0.75rem; font-size: 1.25rem;">Discover Traders</h3>
                <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;">
                    Browse through top-performing traders and analyze their strategies.
                </p>
            </div>
            <div style="text-align: center; padding: 1.5rem;">
                <div style="width: 64px; height: 64px; border-radius: 16px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; box-shadow: 0 8px 24px rgba(16, 185, 129, 0.35);">
                    2
                </div>
                <h3 style="margin-bottom: 0.75rem; font-size: 1.25rem;">Copy Trades</h3>
                <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;">
                    Automatically copy the trades of your chosen traders with one click.
                </p>
            </div>
            <div style="text-align: center; padding: 1.5rem;">
                <div style="width: 64px; height: 64px; border-radius: 16px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); margin: 0 auto 1rem; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; box-shadow: 0 8px 24px rgba(245, 158, 11, 0.35);">
                    3
                </div>
                <h3 style="margin-bottom: 0.75rem; font-size: 1.25rem;">Watch Your Portfolio Grow</h3>
                <p style="color: var(--text-secondary); line-height: 1.7; font-size: 1rem;">
                    Monitor your portfolio in real-time and adjust as needed.
                </p>
            </div>
        </div>
    </section>
</div>
