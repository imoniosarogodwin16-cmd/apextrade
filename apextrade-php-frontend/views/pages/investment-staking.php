<?php
$user = Session::get('user') ?? [];
$firstName = e($user['first_name'] ?? $user['username'] ?? 'Investor');
?>

<!-- ====== PAGE HEADER ====== -->
<div class="dash-header">
    <div class="dash-greeting">
        <h1>Staking Plans</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date">Earn passive income with crypto staking</span>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="/investment" class="btn btn-secondary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            Back to Invest
        </a>
    </div>
</div>

<!-- ====== ACTIVE STAKINGS ====== -->
<?php if (!empty($userStakings)): ?>
<div class="section-card">
    <div class="section-header">
        <h2>Your Active Stakings</h2>
    </div>
    <div class="staking-grid">
        <?php foreach ($userStakings as $staking): ?>
            <?php
            $plan = $staking['plan'] ?? [];
            $amount = floatval($staking['amount'] ?? 0);
            $earned = floatval($staking['earned'] ?? 0);
            $apy = floatval($plan['apy'] ?? 0);
            $startDate = date('M j, Y', strtotime($staking['created_at'] ?? 'now'));
            $endDate = date('M j, Y', strtotime($staking['end_date'] ?? '+30 days'));
            $daysLeft = max(0, ceil((strtotime($staking['end_date'] ?? '+30 days') - time()) / (24 * 60 * 60)));
            ?>
            <div class="staking-card active">
                <div class="staking-header">
                    <h3><?= e($plan['name'] ?? 'Staking Plan') ?></h3>
                    <span class="staking-status active">Active</span>
                </div>
                <div class="staking-stats">
                    <div class="stat-row">
                        <span class="stat-label">Staked Amount</span>
                        <span class="stat-value">$<?= number_format($amount, 2) ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Total Earned</span>
                        <span class="stat-value positive">+$<?= number_format($earned, 2) ?></span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">APY</span>
                        <span class="stat-value"><?= number_format($apy, 2) ?>%</span>
                    </div>
                    <div class="stat-row">
                        <span class="stat-label">Days Remaining</span>
                        <span class="stat-value"><?= $daysLeft ?> days</span>
                    </div>
                </div>
                <div class="staking-dates">
                    <small>Started: <?= $startDate ?> • Ends: <?= $endDate ?></small>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- ====== AVAILABLE STAKING PLANS ====== -->
<div class="section-card">
    <div class="section-header">
        <h2>Available Staking Plans</h2>
        <p style="color: var(--text-muted); font-size: 0.9rem;">Choose a plan that fits your investment strategy</p>
    </div>
    
    <?php if (!empty($plans)): ?>
        <div class="staking-plans-grid">
            <?php foreach ($plans as $plan): ?>
                <?php
                $planId = intval($plan['id'] ?? 0);
                $name = e($plan['name'] ?? 'Staking Plan');
                $apy = floatval($plan['apy'] ?? 0);
                $minAmount = floatval($plan['min_amount'] ?? 100);
                $maxAmount = floatval($plan['max_amount'] ?? 10000);
                $durationDays = intval($plan['duration_days'] ?? 30);
                $description = e($plan['description'] ?? 'Earn rewards by staking your crypto assets');
                $isPopular = boolval($plan['is_popular'] ?? false);
                ?>
                <div class="staking-plan-card <?= $isPopular ? 'popular' : '' ?>">
                    <?php if ($isPopular): ?>
                        <div class="popular-badge">Most Popular</div>
                    <?php endif; ?>
                    
                    <div class="plan-header">
                        <h3><?= $name ?></h3>
                        <div class="plan-apy"><?= number_format($apy, 2) ?>% <span>APY</span></div>
                    </div>
                    
                    <div class="plan-details">
                        <p><?= $description ?></p>
                        <div class="plan-specs">
                            <div class="spec-item">
                                <span class="spec-label">Minimum</span>
                                <span class="spec-value">$<?= number_format($minAmount, 0) ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Maximum</span>
                                <span class="spec-value">$<?= number_format($maxAmount, 0) ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Duration</span>
                                <span class="spec-value"><?= $durationDays ?> days</span>
                            </div>
                        </div>
                    </div>
                    
                    <form method="POST" class="staking-form">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="plan_id" value="<?= $planId ?>">
                        <div class="form-group">
                            <label for="amount_<?= $planId ?>">Amount to Stake ($)</label>
                            <input type="number" 
                                   id="amount_<?= $planId ?>" 
                                   name="amount" 
                                   min="<?= $minAmount ?>" 
                                   max="<?= $maxAmount ?>" 
                                   step="0.01" 
                                   placeholder="<?= number_format($minAmount, 0) ?>"
                                   required
                                   class="form-input">
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Start Staking</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="color: var(--text-muted); margin: 0 auto 1rem;">
                <line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
            <p style="color: var(--text-muted); font-size: 1rem; margin-bottom: 1rem;">No staking plans available</p>
            <a href="/investment" class="btn btn-primary">Back to Investments</a>
        </div>
    <?php endif; ?>
</div>

<style>
.section-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
}

.section-header {
    margin-bottom: 2rem;
}

.section-header h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.staking-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 1.5rem;
}

.staking-card {
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.5rem;
}

.staking-card.active {
    border-color: var(--primary);
    background: rgba(102,126,234,0.05);
}

.staking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.staking-header h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-primary);
}

.staking-status {
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.staking-status.active {
    background: rgba(16,185,129,0.1);
    color: #10b981;
}

.staking-stats {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.stat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--text-muted);
}

.stat-value {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
}

.stat-value.positive {
    color: #10b981;
}

.staking-dates {
    padding-top: 1rem;
    border-top: 1px solid var(--border-light);
    color: var(--text-muted);
    font-size: 0.8rem;
}

.staking-plans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 2rem;
}

.staking-plan-card {
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
    position: relative;
    transition: all 0.2s;
}

.staking-plan-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.staking-plan-card.popular {
    border-color: var(--primary);
    background: rgba(102,126,234,0.05);
}

.popular-badge {
    position: absolute;
    top: -10px;
    right: 2rem;
    background: var(--primary-gradient);
    color: white;
    padding: 0.4rem 1rem;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
}

.plan-header {
    text-align: center;
    margin-bottom: 2rem;
}

.plan-header h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
}

.plan-apy {
    font-family: 'JetBrains Mono', monospace;
    font-size: 2rem;
    font-weight: 700;
    color: var(--primary);
    line-height: 1;
}

.plan-apy span {
    font-size: 0.8rem;
    color: var(--text-muted);
    font-weight: 500;
}

.plan-details p {
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 2rem;
}

.plan-specs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 2rem;
}

.spec-item {
    text-align: center;
}

.spec-label {
    display: block;
    font-size: 0.75rem;
    color: var(--text-muted);
    text-transform: uppercase;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.spec-value {
    display: block;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
}

.staking-form {
    margin-top: 2rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.form-input {
    width: 100%;
    padding: 0.75rem;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg-card);
    font-size: 0.875rem;
    color: var(--text-primary);
    font-family: 'JetBrains Mono', monospace;
}

.form-input:focus {
    outline: none;
    border-color: var(--primary);
}

.btn-full {
    width: 100%;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}
</style>