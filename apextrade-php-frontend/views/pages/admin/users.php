<?php
/**
 * Task 1.1: User Management - List with Advanced Filtering
 */
?>
<div class="container mt-6">
    <div class="flex items-center justify-between mb-6">
        <h1 class="page-title">User Management</h1>
        <a href="/admin" class="btn btn-secondary">← Back to Admin</a>
    </div>

    <?php if (Session::hasFlash('success')): ?>
        <div class="alert alert-success mb-4"><?= Session::flash('success') ?></div>
    <?php endif; ?>
    
    <?php if (Session::hasFlash('error')): ?>
        <div class="alert alert-error mb-4"><?= Session::flash('error') ?></div>
    <?php endif; ?>

    <!-- Filters Card -->
    <div class="auth-card mb-6">
        <h2 class="text-xl font-bold mb-4">Filters</h2>
        <form method="GET" action="/admin/users" id="filterForm" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <!-- Status Filter -->
                <div>
                    <label class="block text-sm font-medium mb-1" for="status">Status</label>
                    <select id="status" name="status" class="w-full p-2 border border-gray-300 rounded-lg">
                        <option value="">All Status</option>
                        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="suspended" <?= ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        <option value="banned" <?= ($filters['status'] ?? '') === 'banned' ? 'selected' : '' ?>>Banned</option>
                    </select>
                </div>

                <!-- Balance Range -->
                <div>
                    <label class="block text-sm font-medium mb-1" for="min_balance">Min Balance</label>
                    <input type="number" id="min_balance" name="min_balance" step="0.01" 
                           value="<?= e($filters['min_balance'] ?? '') ?>" 
                           placeholder="0.00" class="w-full p-2 border border-gray-300 rounded-lg">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="max_balance">Max Balance</label>
                    <input type="number" id="max_balance" name="max_balance" step="0.01" 
                           value="<?= e($filters['max_balance'] ?? '') ?>" 
                           placeholder="0.00" class="w-full p-2 border border-gray-300 rounded-lg">
                </div>

                <!-- Signup Date -->
                <div>
                    <label class="block text-sm font-medium mb-1" for="created_from">Signup From</label>
                    <input type="date" id="created_from" name="created_from" 
                           value="<?= e($filters['created_from'] ?? '') ?>" 
                           class="w-full p-2 border border-gray-300 rounded-lg">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="created_to">Signup To</label>
                    <input type="date" id="created_to" name="created_to" 
                           value="<?= e($filters['created_to'] ?? '') ?>" 
                           class="w-full p-2 border border-gray-300 rounded-lg">
                </div>

                <!-- Search -->
                <div>
                    <label class="block text-sm font-medium mb-1" for="search">Search (Name/Email)</label>
                    <input type="text" id="search" name="search" 
                           value="<?= e($filters['search'] ?? '') ?>" 
                           placeholder="Enter name or email" class="w-full p-2 border border-gray-300 rounded-lg">
                </div>
            </div>

            <div class="flex gap-2 pt-2">
                <button type="submit" class="btn btn-primary">Apply Filters</button>
                <a href="/admin/users" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Active Filters Display -->
    <?php if (!empty($filters)): ?>
        <div class="mb-4 flex flex-wrap gap-2">
            <?php foreach ($filters as $key => $value): ?>
                <?php if (!empty($value)): ?>
                    <div class="badge badge-info">
                        <span><?= e($key) ?>: <?= e(strlen($value) > 20 ? substr($value, 0, 20) . '...' : $value) ?></span>
                        <a href="<?= removeFilter($key) ?>" class="ml-2 font-bold hover:text-red-600">×</a>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Users Table -->
    <div class="auth-card">
        <h2 class="text-xl font-bold mb-4">Users</h2>
        <?php if (empty($users)): ?>
            <p class="text-gray-500 text-center py-8">No users found</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">ID</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Name</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Email</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Status</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Balance</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Joined</th>
                            <th class="px-4 py-2 text-left text-sm font-semibold border-b">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3 font-mono text-sm"><?= e($user['id']) ?></td>
                                <td class="px-4 py-3"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></td>
                                <td class="px-4 py-3 text-sm"><?= e($user['email']) ?></td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php
                                            $status = strtolower($user['status'] ?? 'active');
                                            if ($status === 'active') echo 'bg-green-100 text-green-700';
                                            elseif ($status === 'suspended') echo 'bg-yellow-100 text-yellow-700';
                                            elseif ($status === 'banned') echo 'bg-red-100 text-red-700';
                                            else echo 'bg-gray-100 text-gray-700';
                                        ?>
                                    ">
                                        <?= ucfirst(e($status)) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    $<?= number_format($user['balance'] ?? 0, 2) ?>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <?= isset($user['created_at']) ? date('M d, Y', strtotime($user['created_at'])) : '-' ?>
                                </td>
                                <td class="px-4 py-3">
                                    <a href="/admin/users/<?= e($user['id']) ?>" class="btn btn-sm btn-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination && ($pagination['last_page'] ?? 1) > 1): ?>
                <div class="flex justify-center gap-2 mt-6">
                    <?php if ($pagination['current_page'] > 1): ?>
                        <a href="<?= paginationLink(1) ?>" class="btn btn-secondary">First</a>
                        <a href="<?= paginationLink($pagination['current_page'] - 1) ?>" class="btn btn-secondary">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['last_page'], $pagination['current_page'] + 2); $i++): ?>
                        <?php if ($i === $pagination['current_page']): ?>
                            <span class="btn btn-primary" disabled><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= paginationLink($i) ?>" class="btn btn-secondary"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($pagination['current_page'] < $pagination['last_page']): ?>
                        <a href="<?= paginationLink($pagination['current_page'] + 1) ?>" class="btn btn-secondary">Next</a>
                        <a href="<?= paginationLink($pagination['last_page']) ?>" class="btn btn-secondary">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function removeFilter(key) {
    const params = new URLSearchParams(window.location.search);
    params.delete(key);
    return '/admin/users' + (params.toString() ? '?' + params.toString() : '');
}

function paginationLink(page) {
    const params = new URLSearchParams(window.location.search);
    params.set('page', page);
    return '/admin/users?' + params.toString();
}
</script>

<style>
.badge {
    @apply inline-flex items-center gap-2 px-3 py-1 rounded-full text-sm;
}

.badge-info {
    @apply bg-blue-100 text-blue-700;
}

.alert {
    @apply px-4 py-3 rounded-lg;
}

.alert-success {
    @apply bg-green-100 text-green-700;
}

.alert-error {
    @apply bg-red-100 text-red-700;
}

.btn {
    @apply inline-flex items-center gap-2 px-4 py-2 rounded-lg font-medium transition;
}

.btn-primary {
    @apply bg-blue-600 text-white hover:bg-blue-700;
}

.btn-secondary {
    @apply bg-gray-200 text-gray-800 hover:bg-gray-300;
}

.btn-sm {
    @apply px-3 py-1 text-sm;
}
</style>
