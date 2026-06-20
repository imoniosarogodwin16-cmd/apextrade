<?php
// Usage: View::component('trader-card', ['trader' => $traderData]);
?>

<div class="trader-card">
    <div class="trader-header">
        <?php if (!empty($trader['avatar'])): ?>
            <img src="<?= e($trader['avatar']) ?>" alt="<?= e($trader['username']) ?>" class="trader-avatar">
        <?php else: ?>
            <div class="trader-avatar-placeholder"><?= strtoupper(substr(e($trader['username']), 0, 2)) ?></div>
        <?php endif; ?>
        <div class="trader-info">
            <h3><?= e($trader['username']) ?></h3>
            <span class="risk-badge risk-<?= strtolower(e($trader['risk_level'])) ?>">
                <?= e($trader['risk_level']) ?> Risk
            </span>
        </div>
    </div>
    
    <div class="trader-stats">
        <div class="stat">
            <span class="stat-label">ROI (30d)</span>
            <span class="stat-value <?= $trader['roi_30d'] >= 0 ? 'positive' : 'negative' ?>">
                <?= $trader['roi_30d'] >= 0 ? '+' : '' ?><?= number_format($trader['roi_30d'], 2) ?>%
            </span>
        </div>
        <div class="stat">
            <span class="stat-label">AUM</span>
            <span class="stat-value">$<?= number_format($trader['aum'], 0) ?></span>
        </div>
        <div class="stat">
            <span class="stat-label">Win Rate</span>
            <span class="stat-value"><?= number_format($trader['win_rate'], 1) ?>%</span>
        </div>
        <div class="stat">
            <span class="stat-label">Copiers</span>
            <span class="stat-value"><?= number_format($trader['copiers_count'], 0) ?></span>
        </div>
    </div>
    
    <div class="trader-actions">
        <a href="<?= url('traders/' . e($trader['id'])) ?>" class="btn btn-secondary">View Profile</a>
    </div>
</div>
