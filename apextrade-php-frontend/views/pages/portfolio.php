<div class="portfolio-page">
    <h1>My Portfolio</h1>
    
    <?php if ($portfolio): ?>
        <!-- Portfolio Metrics -->
        <section class="portfolio-metrics">
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-label">Total Value</span>
                    <span class="stat-value">$<?= number_format($portfolio['total_value'], 2) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Daily PnL</span>
                    <span class="stat-value <?= $portfolio['daily_pnl'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $portfolio['daily_pnl'] >= 0 ? '+' : '' ?>$<?= number_format($portfolio['daily_pnl'], 2) ?>
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Unrealized PnL</span>
                    <span class="stat-value <?= $portfolio['unrealized_pnl'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $portfolio['unrealized_pnl'] >= 0 ? '+' : '' ?>$<?= number_format($portfolio['unrealized_pnl'], 2) ?>
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Profit</span>
                    <span class="stat-value <?= $portfolio['total_profit'] >= 0 ? 'positive' : 'negative' ?>">
                        <?= $portfolio['total_profit'] >= 0 ? '+' : '' ?>$<?= number_format($portfolio['total_profit'], 2) ?>
                    </span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Total Fees</span>
                    <span class="stat-value">$<?= number_format($portfolio['total_fees_paid'], 2) ?></span>
                </div>
            </div>
        </section>
        
        <!-- Copied Traders Section -->
        <section class="copied-traders">
            <h2>Copied Traders</h2>
            <?php if (!empty($portfolio['copies'])): ?>
                <table class="copies-table">
                    <thead>
                        <tr>
                            <th>Trader</th>
                            <th>Allocation</th>
                            <th>Current Value</th>
                            <th>PnL</th>
                            <th>ROI</th>
                            <th>Stop Loss</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($portfolio['copies'] as $copy): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('traders/' . e($copy['trader']['id'])) ?>" class="trader-link">
                                        <strong><?= e($copy['trader']['username']) ?></strong>
                                    </a>
                                </td>
                                <td>$<?= number_format($copy['allocation'], 2) ?></td>
                                <td>$<?= number_format($copy['current_value'], 2) ?></td>
                                <td class="<?= $copy['pnl'] >= 0 ? 'positive' : 'negative' ?>">
                                    <?= $copy['pnl'] >= 0 ? '+' : '' ?>$<?= number_format($copy['pnl'], 2) ?>
                                </td>
                                <td class="<?= $copy['roi'] >= 0 ? 'positive' : 'negative' ?>">
                                    <?= $copy['roi'] >= 0 ? '+' : '' ?><?= number_format($copy['roi'], 2) ?>%
                                </td>
                                <td><?= number_format($copy['stop_loss_percent'], 1) ?>%</td>
                                <td>
                                    <span class="badge badge-<?= strtolower($copy['status']) ?>">
                                        <?= e($copy['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button 
                                            class="btn btn-sm btn-secondary" 
                                            onclick="showAdjustModal(<?= $copy['id'] ?>, <?= $copy['allocation'] ?>)"
                                        >
                                            Adjust
                                        </button>
                                        <form method="POST" action="/portfolio/stop/<?= $copy['id'] ?>" style="display: inline;">
                                            <?= Csrf::field() ?>
                                            <button 
                                                type="submit" 
                                                class="btn btn-sm btn-danger"
                                                onclick="return confirm('Are you sure you want to stop copying this trader?')"
                                            >
                                                Stop
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="no-data">You are not currently copying any traders</p>
                <a href="/traders" class="btn btn-primary">Discover Traders</a>
            <?php endif; ?>
        </section>
        
        <!-- Trade History Section -->
        <?php if (!empty($portfolio['trade_history'])): ?>
            <section class="trade-history">
                <h2>Recent Trades</h2>
                <table class="trades-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Trader</th>
                            <th>Pair</th>
                            <th>Side</th>
                            <th>Amount</th>
                            <th>PnL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($portfolio['trade_history'], 0, 10) as $trade): ?>
                            <tr>
                                <td><?= date('Y-m-d H:i', strtotime($trade['created_at'])) ?></td>
                                <td><?= e($trade['trader']['username']) ?></td>
                                <td><strong><?= e($trade['pair']) ?></strong></td>
                                <td><span class="badge badge-<?= strtolower($trade['side']) ?>"><?= e($trade['side']) ?></span></td>
                                <td><?= number_format($trade['amount'], 4) ?></td>
                                <td class="<?= $trade['pnl'] >= 0 ? 'positive' : 'negative' ?>">
                                    <?= $trade['pnl'] >= 0 ? '+' : '' ?>$<?= number_format($trade['pnl'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        <?php endif; ?>
        
    <?php else: ?>
        <p class="no-data">Unable to load portfolio data</p>
    <?php endif; ?>
</div>

<!-- Adjust Allocation Modal -->
<div id="adjust-modal" class="modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2>Adjust Allocation</h2>
            <button class="modal-close" aria-label="Close modal">&times;</button>
        </div>
        
        <form id="adjust-form" method="POST" class="modal-body">
            <?= Csrf::field() ?>
            <input type="hidden" id="adjust-copy-id" name="copy_id">
            
            <div class="form-group">
                <label for="new-allocation">New Allocation ($)</label>
                <input 
                    type="number" 
                    id="new-allocation" 
                    name="allocation" 
                    min="10" 
                    step="0.01"
                    required
                >
                <p class="form-help">Minimum allocation: $10</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary modal-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAdjustModal(copyId, currentAllocation) {
    document.getElementById('adjust-copy-id').value = copyId;
    document.getElementById('new-allocation').value = currentAllocation;
    document.getElementById('adjust-form').action = '/portfolio/adjust/' + copyId;
    
    const modal = new Modal('adjust-modal');
    modal.open();
}

// Modal close handlers
document.querySelectorAll('.modal-close, .modal-cancel').forEach(el => {
    el.addEventListener('click', () => {
        document.getElementById('adjust-modal')?.classList.remove('active');
    });
});
</script>
