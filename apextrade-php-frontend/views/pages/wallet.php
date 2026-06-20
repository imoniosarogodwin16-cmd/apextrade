<div class="wallet-page">
    <!-- Wallet Header -->
    <section class="section">
        <div class="section-header">
            <h2 style="display: flex; align-items: center; gap: 0.75rem;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                    <line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                Wallet
            </h2>
            <a href="/wallet/deposit" class="btn btn-primary">Deposit</a>
        </div>
    </section>

    <!-- Wallet Balances -->
    <section class="section">
        <div class="section-header">
            <h3 style="font-size: 1.25rem;">Your Assets</h3>
        </div>
        <?php if (!empty($wallets)): ?>
            <div class="wallet-grid">
                <?php foreach ($wallets as $wallet): ?>
                    <?php if (in_array(strtoupper($wallet['crypto_asset']['symbol'] ?? $wallet['symbol'] ?? ''), ['BTC', 'ETH', 'USDT'])): ?>
                        <div class="wallet-card">
                            <div class="wallet-card-header">
                                <div class="wallet-icon">
                                    <?= strtoupper(substr($wallet['crypto_asset']['symbol'] ?? $wallet['symbol'] ?? 'ASSET', 0, 1)) ?>
                                </div>
                                <div>
                                    <h4><?= e($wallet['crypto_asset']['symbol'] ?? $wallet['symbol'] ?? 'Unknown') ?></h4>
                                    <span class="text-small"><?= e($wallet['crypto_asset']['name'] ?? $wallet['name'] ?? 'Asset') ?></span>
                                </div>
                            </div>
                            <div class="wallet-card-body">
                                <div class="wallet-balance">
                                    <span class="balance-amount"><?= number_format($wallet['balance'] ?? 0, 8) ?></span>
                                    <span class="balance-currency"><?= e($wallet['crypto_asset']['symbol'] ?? $wallet['symbol'] ?? '') ?></span>
                                </div>
                            </div>
                            <div class="wallet-card-footer">
                                <a href="/wallet/deposit?asset=<?= $wallet['crypto_asset']['id'] ?? $wallet['id'] ?? '' ?>" class="btn btn-sm btn-secondary">Deposit</a>
                                <button class="btn btn-sm btn-outline" disabled>Withdraw</button>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-data">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">💳</div>
                <p style="font-size: 1.0625rem;">No wallet data available yet</p>
                <a href="/wallet/deposit" class="btn btn-primary" style="margin-top: 1rem;">Deposit Funds</a>
            </div>
        <?php endif; ?>
    </section>

    <!-- Transaction History -->
    <section class="section">
        <div class="section-header">
            <h3 style="font-size: 1.25rem;">Transaction History</h3>
        </div>
        <?php if (!empty($transactions)): ?>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Asset</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td>
                                    <span class="badge badge-<?= e($tx['type'] ?? 'info') ?>">
                                        <?= e(ucfirst($tx['type'] ?? 'Unknown')) ?>
                                    </span>
                                </td>
                                <td><strong><?= e($tx['symbol'] ?? '') ?></strong></td>
                                <td><?= number_format($tx['amount'] ?? 0, 8) ?></td>
                                <td>
                                    <span class="badge badge-<?= e($tx['status'] ?? 'info') ?>">
                                        <?= e(ucfirst($tx['status'] ?? 'Pending')) ?>
                                    </span>
                                </td>
                                <td><?= e($tx['created_at'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-data">
                <div style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.5;">📜</div>
                <p style="font-size: 1.0625rem;">No transactions yet</p>
            </div>
        <?php endif; ?>
    </section>
</div>
