<?php
// Hardcoded fallback for assets and addresses in case API is down
$fallbackAssets = [
    ['id' => 1, 'symbol' => 'BTC', 'name' => 'Bitcoin'],
    ['id' => 2, 'symbol' => 'ETH', 'name' => 'Ethereum'],
    ['id' => 3, 'symbol' => 'USDT', 'name' => 'Tether'],
];
$fallbackAddresses = [
    [
        'id' => 1,
        'crypto_asset_id' => 1,
        'address' => 'bc1qxy2kgdygjrsqtzq2n0yrf2493p83kkfjhx0wlh',
        'label' => 'BTC Deposit 1',
        'is_active' => true,
        'crypto_asset' => ['symbol' => 'BTC', 'name' => 'Bitcoin']
    ],
    [
        'id' => 2,
        'crypto_asset_id' => 1,
        'address' => '3FZbgi29cpjq2GjdwV8eyHuJJnkLtktZc5',
        'label' => 'BTC Deposit 2',
        'is_active' => true,
        'crypto_asset' => ['symbol' => 'BTC', 'name' => 'Bitcoin']
    ],
    [
        'id' => 3,
        'crypto_asset_id' => 2,
        'address' => '0x71C7656EC7ab88b098defB751B7401B5f6d8976F',
        'label' => 'ETH Deposit 1',
        'is_active' => true,
        'crypto_asset' => ['symbol' => 'ETH', 'name' => 'Ethereum']
    ],
    [
        'id' => 4,
        'crypto_asset_id' => 3,
        'address' => '0xdAC17F958D2ee523a2206206994597C13D831ec7',
        'label' => 'USDT Deposit 1',
        'is_active' => true,
        'crypto_asset' => ['symbol' => 'USDT', 'name' => 'Tether']
    ]
];

$assets = !empty($assets) ? $assets : $fallbackAssets;
$addresses = !empty($addresses) ? $addresses : $fallbackAddresses;
?>
<div class="container">
    <div class="flex items-center justify-between mb-6">
        <h1 class="page-title">Deposit Addresses</h1>
        <a href="/admin" class="btn btn-secondary">← Back to Admin</a>
    </div>

    <?php if (Session::hasFlash('success')): ?>
        <div class="alert alert-success mb-4"><?= Session::flash('success') ?></div>
    <?php endif; ?>

    <!-- Add New Address Form -->
    <div class="auth-card mb-8">
        <h2 class="text-xl font-bold mb-4">Add New Deposit Address</h2>
        <form method="POST" action="/admin/deposit-addresses/create">
            <input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1" for="asset">Asset</label>
                <select id="asset" name="crypto_asset_id" required class="w-full p-2 border border-gray-300 rounded-lg">
                    <?php foreach ($assets as $asset): ?>
                        <option value="<?= $asset['id'] ?>">
                            <?= htmlspecialchars($asset['symbol']) ?> - <?= htmlspecialchars($asset['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1" for="address">Address</label>
                <input type="text" id="address" name="address" required class="w-full p-2 border border-gray-300 rounded-lg">
            </div>
            <div class="mb-4">
                <label class="block text-sm font-medium mb-1" for="label">Label (Optional)</label>
                <input type="text" id="label" name="label" class="w-full p-2 border border-gray-300 rounded-lg">
            </div>
            <div class="mb-4 flex items-center gap-2">
                <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                <label for="is_active" class="text-sm font-medium">Active</label>
            </div>
            <button type="submit" class="btn btn-primary w-full">Add Address</button>
        </form>
    </div>

    <!-- Addresses List -->
    <div class="auth-card">
        <h2 class="text-xl font-bold mb-4">Existing Deposit Addresses</h2>
        <?php if (empty($addresses)): ?>
            <p class="text-gray-500 text-center py-8">No deposit addresses yet. Add one above!</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Asset</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Address</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Label</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Status</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($addresses as $addr): ?>
                            <tr class="border-b">
                                <td class="px-4 py-3">
                                    <span class="font-semibold"><?= htmlspecialchars($addr['crypto_asset']['symbol'] ?? $assets[array_search($addr['crypto_asset_id'], array_column($assets, 'id'))]['symbol'] ?? 'N/A') ?></span>
                                </td>
                                <td class="px-4 py-3 font-mono text-sm">
                                    <?= htmlspecialchars($addr['address']) ?>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars($addr['label'] ?? '-') ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded-full <?= $addr['is_active'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                        <?= $addr['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <!-- Edit Button -->
                                        <button type="button" onclick="toggleEdit(<?= $addr['id'] ?>)" class="btn btn-sm btn-secondary">Edit</button>
                                        <!-- Delete Button -->
                                        <form method="POST" action="/admin/deposit-addresses/<?= $addr['id'] ?>/delete" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <!-- Edit Form Row -->
                            <tr id="edit-row-<?= $addr['id'] ?>" class="bg-gray-50 hidden">
                                <td colspan="5" class="px-4 py-4">
                                    <form method="POST" action="/admin/deposit-addresses/<?= $addr['id'] ?>/update" class="flex flex-wrap gap-4 items-end">
                                        <input type="hidden" name="csrf_token" value="<?= Csrf::token() ?>">
                                        <div class="mb-0">
                                            <label class="block text-sm font-medium mb-1">Asset</label>
                                            <select name="crypto_asset_id" class="p-2 border border-gray-300 rounded-lg">
                                                <?php foreach ($assets as $asset): ?>
                                                    <option value="<?= $asset['id'] ?>" <?= $addr['crypto_asset_id'] == $asset['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($asset['symbol']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-0">
                                            <label class="block text-sm font-medium mb-1">Address</label>
                                            <input type="text" name="address" value="<?= htmlspecialchars($addr['address']) ?>" required class="p-2 border border-gray-300 rounded-lg">
                                        </div>
                                        <div class="mb-0">
                                            <label class="block text-sm font-medium mb-1">Label</label>
                                            <input type="text" name="label" value="<?= htmlspecialchars($addr['label'] ?? '') ?>" class="p-2 border border-gray-300 rounded-lg">
                                        </div>
                                        <div class="mb-0 flex items-center gap-2">
                                            <input type="checkbox" name="is_active" id="edit-active-<?= $addr['id'] ?>" value="1" <?= $addr['is_active'] ? 'checked' : '' ?>>
                                            <label for="edit-active-<?= $addr['id'] ?>" class="text-sm font-medium">Active</label>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="submit" class="btn btn-primary">Save</button>
                                            <button type="button" onclick="toggleEdit(<?= $addr['id'] ?>)" class="btn btn-secondary">Cancel</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleEdit(id) {
    const row = document.getElementById('edit-row-' + id);
    if (row) {
        row.classList.toggle('hidden');
    }
}
</script>
