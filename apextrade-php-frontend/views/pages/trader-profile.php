<div class="trader-profile-page">
    <div class="profile-header">
        <div class="profile-info">
            <?php if (!empty($trader['avatar'])): ?>
                <img src="<?= e($trader['avatar']) ?>" alt="<?= e($trader['username']) ?>" class="profile-avatar">
            <?php else: ?>
                <div class="profile-avatar-placeholder"><?= strtoupper(substr(e($trader['username']), 0, 2)) ?></div>
            <?php endif; ?>
            <div>
                <h1><?= e($trader['username']) ?></h1>
                <span class="risk-badge risk-<?= strtolower(e($trader['risk_level'])) ?>">
                    <?= e($trader['risk_level']) ?> Risk
                </span>
            </div>
        </div>
        <button class="btn btn-primary" onclick="openCopyModal(<?= $trader['id'] ?>)">Copy Trader</button>
    </div>
    
    <!-- Stats Grid -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-label">ROI (30d)</span>
            <span class="stat-value <?= ($trader['roi_30d'] ?? 0) >= 0 ? 'positive' : 'negative' ?>">
                <?= ($trader['roi_30d'] ?? 0) >= 0 ? '+' : '' ?><?= number_format($trader['roi_30d'] ?? 0, 2) ?>%
            </span>
        </div>
        <div class="stat-card">
            <span class="stat-label">AUM</span>
            <span class="stat-value">$<?= number_format($trader['aum'] ?? 0, 0) ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Win Rate</span>
            <span class="stat-value"><?= number_format($trader['win_rate'] ?? 0, 1) ?>%</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Copiers</span>
            <span class="stat-value"><?= number_format($trader['copiers_count'] ?? 0, 0) ?></span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Max Drawdown</span>
            <span class="stat-value negative"><?= number_format($trader['max_drawdown'] ?? 0, 2) ?>%</span>
        </div>
        <div class="stat-card">
            <span class="stat-label">Sharpe Ratio</span>
            <span class="stat-value"><?= number_format($trader['sharpe_ratio'] ?? 0, 2) ?></span>
        </div>
    </div>
    
    <!-- Performance Chart -->
    <section class="performance-section">
        <h2>Performance History</h2>
        <div class="chart-container">
            <canvas id="performance-chart"></canvas>
        </div>
    </section>
    
    <!-- Open Positions -->
    <section class="positions-section">
        <h2>Open Positions</h2>
        <?php if (!empty($positions)): ?>
            <table class="positions-table">
                <thead>
                    <tr>
                        <th>Pair</th>
                        <th>Side</th>
                        <th>Entry Price</th>
                        <th>Current Price</th>
                        <th>Amount</th>
                        <th>PnL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($positions as $position): ?>
                        <tr>
                            <td><strong><?= e($position['pair']) ?></strong></td>
                            <td><span class="badge badge-<?= strtolower($position['side']) ?>"><?= e($position['side']) ?></span></td>
                            <td>$<?= number_format($position['entry_price'], 2) ?></td>
                            <td>$<?= number_format($position['current_price'], 2) ?></td>
                            <td><?= number_format($position['amount'], 4) ?></td>
                            <td class="<?= $position['pnl'] >= 0 ? 'positive' : 'negative' ?>">
                                <?= $position['pnl'] >= 0 ? '+' : '' ?>$<?= number_format($position['pnl'], 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data">No open positions</p>
        <?php endif; ?>
    </section>
    
    <!-- Trade History -->
    <section class="history-section">
        <h2>Trade History</h2>
        <?php if (!empty($history)): ?>
            <table class="history-table">
                <thead>
                    <tr>
                        <th>Pair</th>
                        <th>Side</th>
                        <th>Entry Price</th>
                        <th>Exit Price</th>
                        <th>PnL</th>
                        <th>Duration</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $trade): ?>
                        <tr>
                            <td><strong><?= e($trade['pair']) ?></strong></td>
                            <td><span class="badge badge-<?= strtolower($trade['side']) ?>"><?= e($trade['side']) ?></span></td>
                            <td>$<?= number_format($trade['entry_price'], 2) ?></td>
                            <td>$<?= number_format($trade['exit_price'], 2) ?></td>
                            <td class="<?= $trade['pnl'] >= 0 ? 'positive' : 'negative' ?>">
                                <?= $trade['pnl'] >= 0 ? '+' : '' ?>$<?= number_format($trade['pnl'], 2) ?>
                            </td>
                            <td><?= e($trade['duration']) ?></td>
                            <td><?= date('Y-m-d H:i', strtotime($trade['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-data">No trade history available</p>
        <?php endif; ?>
    </section>
</div>

<?php View::component('copy-modal', ['trader' => $trader]); ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
function openCopyModal(traderId) {
    const modal = new Modal('copy-trader-modal');
    modal.open();
}

// Render performance chart
<?php if (!empty($performance)): ?>
const ctx = document.getElementById('performance-chart');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($performance, 'date')) ?>,
        datasets: [{
            label: 'Cumulative Return (%)',
            data: <?= json_encode(array_column($performance, 'cumulative_return')) ?>,
            borderColor: '#4CAF50',
            backgroundColor: 'rgba(76, 175, 80, 0.1)',
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});
<?php endif; ?>
</script>
