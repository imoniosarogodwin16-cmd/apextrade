<?php
ob_start();
?>

<!-- ====== PAGE HEADER ====== -->
<div class="dash-header">
    <div class="dash-greeting">
        <h1>Support Center</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date">Get help when you need it</span>
        </div>
    </div>
</div>

<!-- ====== SUPPORT CONTENT ====== -->
<div class="support-grid">
    <div class="support-card">
        <div class="support-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
        </div>
        <h3>Live Chat</h3>
        <p>Get instant help from our support team</p>
        <button class="btn btn-primary btn-sm">Start Chat</button>
    </div>

    <div class="support-card">
        <div class="support-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
            </svg>
        </div>
        <h3>Email Support</h3>
        <p>Send us an email and we'll get back to you</p>
        <a href="mailto:support@apextrade.com" class="btn btn-secondary btn-sm">Send Email</a>
    </div>

    <div class="support-card">
        <div class="support-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
        </div>
        <h3>FAQ</h3>
        <p>Find answers to commonly asked questions</p>
        <a href="#faq" class="btn btn-secondary btn-sm">View FAQ</a>
    </div>

    <div class="support-card">
        <div class="support-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14,2 14,8 20,8"/>
                <line x1="16" y1="13" x2="8" y2="13"/>
                <line x1="16" y1="17" x2="8" y2="17"/>
                <line x1="10" y1="9" x2="8" y2="9"/>
            </svg>
        </div>
        <h3>Documentation</h3>
        <p>Learn how to use all ApexTrade features</p>
        <button class="btn btn-secondary btn-sm">View Docs</button>
    </div>
</div>

<!-- ====== FAQ SECTION ====== -->
<div class="faq-section" id="faq">
    <h2>Frequently Asked Questions</h2>
    
    <div class="faq-item">
        <h3>How do I deposit funds?</h3>
        <p>You can deposit funds by going to Wallet → Deposit, select your preferred cryptocurrency, and transfer to the provided address.</p>
    </div>

    <div class="faq-item">
        <h3>What is copy trading?</h3>
        <p>Copy trading allows you to automatically copy the trades of experienced traders. When they make a trade, the same trade is executed in your account proportionally.</p>
    </div>

    <div class="faq-item">
        <h3>How long does KYC verification take?</h3>
        <p>KYC verification typically takes 1-3 business days. You'll receive an email notification once your verification is complete.</p>
    </div>

    <div class="faq-item">
        <h3>What are the withdrawal limits?</h3>
        <p>Withdrawal limits depend on your KYC verification level. Unverified accounts have a $1,000 daily limit, while verified accounts have higher limits.</p>
    </div>
</div>

<style>
.support-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 3rem;
}

.support-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
    text-align: center;
}

.support-icon {
    width: 48px;
    height: 48px;
    background: var(--primary-dim);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    color: var(--primary);
}

.support-card h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.25rem;
    font-weight: 600;
    margin-bottom: 0.5rem;
    color: var(--text-primary);
}

.support-card p {
    color: var(--text-muted);
    margin-bottom: 1.5rem;
}

.faq-section {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
}

.faq-section h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 2rem;
    color: var(--text-primary);
}

.faq-item {
    padding: 1.5rem 0;
    border-bottom: 1px solid var(--border-light);
}

.faq-item:last-child {
    border-bottom: none;
}

.faq-item h3 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.1rem;
    font-weight: 600;
    margin-bottom: 0.75rem;
    color: var(--text-primary);
}

.faq-item p {
    color: var(--text-muted);
    line-height: 1.6;
}
</style>

<?php
$content = ob_get_clean();
echo $content;
?>