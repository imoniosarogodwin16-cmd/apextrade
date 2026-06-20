<div class="kyc-page">
    <section class="section">
        <div class="section-header">
            <h2 style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.5rem;">🆔</span>
                KYC Verification
            </h2>
        </div>
    </section>

    <section class="section">
        <div class="auth-card" style="max-width: 700px; margin: 0 auto;">
            <?php if ($kyc): ?>
                <div class="text-center" style="margin-bottom: 2rem;">
                    <span class="badge badge-<?= e($kyc['status'] ?? 'info') ?>" style="font-size: 1rem; padding: 0.625rem 1.5rem;">
                        <?= e(ucfirst($kyc['status'] ?? 'Pending')) ?>
                    </span>
                </div>

                <div class="modal-info">
                    <h4 style="margin-bottom: 1rem; font-size: 1.125rem;">Application Details</h4>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1.25rem;">
                        <div>
                            <span style="font-size: 0.875rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Full Name</span>
                            <p style="font-weight: 700;"><?= e($kyc['first_name'] ?? '') ?> <?= e($kyc['middle_name'] ?? '') ?> <?= e($kyc['last_name'] ?? '') ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.875rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Level</span>
                            <p style="font-weight: 700;"><?= e(ucfirst($kyc['level'] ?? 'Basic')) ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.875rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Country</span>
                            <p style="font-weight: 700;"><?= e($kyc['country_of_residence'] ?? '') ?></p>
                        </div>
                        <div>
                            <span style="font-size: 0.875rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Submitted At</span>
                            <p style="font-weight: 700;"><?= e($kyc['submitted_at'] ?? '') ?></p>
                        </div>
                    </div>
                </div>

                <?php if (isset($kyc['admin_notes']) && $kyc['admin_notes']): ?>
                    <div class="modal-info" style="background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2);">
                        <h4 style="margin-bottom: 1rem; font-size: 1.125rem; color: var(--danger);">Admin Notes</h4>
                        <p><?= e($kyc['admin_notes']) ?></p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center" style="margin-bottom: 2rem;">
                    <div style="font-size: 4rem; margin-bottom: 1.5rem;">📋</div>
                    <h3 style="margin-bottom: 0.5rem; font-size: 1.5rem;">Verify Your Identity</h3>
                    <p style="color: var(--text-secondary);">Complete KYC to unlock full platform features</p>
                </div>
                <a href="/kyc/submit" class="btn btn-primary" style="width: 100%; padding: 1rem; font-size: 1.0625rem;">
                    Start Verification
                </a>
            <?php endif; ?>
        </div>
    </section>
</div>
