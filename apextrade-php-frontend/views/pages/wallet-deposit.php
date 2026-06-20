<div class="container">
    <h1 class="page-title">Deposit Funds</h1>
    
    <div class="auth-card" style="max-width: 600px; margin: 0 auto;">
        <?php if (isset($depositData)): ?>
            <div class="text-center">
                <h3 style="margin-bottom: 1rem;">Deposit Address</h3>
                <p style="margin-bottom: 1rem;">Send <strong><?= e($depositData['asset']['symbol'] ?? '') ?></strong> to the address below:</p>
                <div style="background: #f3f4f6; padding: 1rem; border-radius: 8px; word-break: break-all; margin-bottom: 1.5rem;">
                    <?= e($depositData['address'] ?? '') ?>
                </div>
                <a href="/wallet" class="btn btn-primary" style="width: 100%;">
                    Back to Wallet
                </a>
            </div>
        <?php else: ?>
            <form method="POST" action="/wallet/deposit">
                <?= Csrf::field() ?>
                
                <div class="form-group">
                    <label for="asset">Select Asset</label>
                    <select id="asset" name="crypto_asset_id" class="form-control" required>
                        <option value="">Choose an asset...</option>
                        <?php foreach ($assets as $asset): ?>
                            <?php if (in_array(strtoupper($asset['symbol'] ?? ''), ['BTC', 'ETH', 'USDT'])): ?>
                                <option value="<?= e($asset['id'] ?? '') ?>" <?= (isset($selectedAsset) && $selectedAsset == $asset['id']) ? 'selected' : '' ?>>
                                    <?= e($asset['symbol'] ?? '') ?> - <?= e($asset['name'] ?? '') ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1rem;">
                    Generate Deposit Address
                </button>
                
                <a href="/wallet" class="btn btn-secondary" style="width: 100%; margin-top: 0.75rem;">
                    Cancel
                </a>
            </form>
        <?php endif; ?>
    </div>
</div>
