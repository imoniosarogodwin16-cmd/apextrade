<div class="profile-page">
    <h1>Your Profile</h1>
    
    <section class="section">
        <div style="display: flex; align-items: center; gap: 2rem; padding-bottom: 2rem; border-bottom: 1px solid var(--border);">
            <div style="width: 100px; height: 100px; border-radius: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 3rem; color: white; font-weight: 900; box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);">
                <?= strtoupper(substr($user['first_name'] ?? $user['username'] ?? 'U', 0, 1)) ?>
            </div>
            <div>
                <h2 style="font-size: 1.75rem; margin-bottom: 0.5rem;">
                    <?= e($user['first_name'] ?? '') ?> 
                    <?= e($user['middle_name'] ?? '') ?> 
                    <?= e($user['last_name'] ?? '') ?>
                </h2>
                <p style="color: var(--text-secondary); font-size: 1.125rem; margin: 0;">@<?= e($user['username'] ?? '') ?></p>
                <p style="color: var(--text-muted); font-size: 0.9375rem; margin-top: 0.25rem;"><?= e($user['email'] ?? '') ?></p>
                <p style="color: var(--text-muted); font-size: 0.9375rem; margin-top: 0.5rem;">
                    Member since <?= date('F j, Y', strtotime($user['created_at'] ?? 'now')) ?>
                </p>
            </div>
        </div>
        
        <div style="margin-top: 2rem;">
            <h3 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Account Information</h3>
            
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
                <div class="stat-card">
                    <span class="stat-label">First Name</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['first_name'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Middle Name</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['middle_name'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Last Name</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['last_name'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Username</span>
                    <span class="stat-value" style="font-size: 1rem;">@<?= e($user['username'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Email</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['email'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Phone Number</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['phone'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Gender</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e(ucfirst($user['gender'] ?? '—')) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Country</span>
                    <span class="stat-value" style="font-size: 1rem;"><?= e($user['country'] ?? '—') ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-label">Bio</span>
                    <span class="stat-value" style="font-size: 1rem; color: var(--text-secondary);"><?= e($user['bio'] ?? 'No bio yet') ?></span>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 3rem; display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="/dashboard" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
    </section>
</div>
