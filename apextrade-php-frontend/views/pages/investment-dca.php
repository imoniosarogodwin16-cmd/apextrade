<?php
$user = Session::get('user') ?? [];
$firstName = e($user['first_name'] ?? $user['username'] ?? 'Investor');
?>

<!-- ====== PAGE HEADER ====== -->
<div class="dash-header">
    <div class="dash-greeting">
        <h1>Dollar Cost Averaging (DCA)</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date">Automate your investments with DCA strategies</span>
        </div>
    </div>
    <div class="dash-header-actions">
        <a href="/investment" class="btn btn-secondary btn-sm">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <polyline points="15 18 9 12 15 6"/>
            </svg>
            Back to Invest
        </a>
    </div>
</div>

<!-- ====== COMING SOON MESSAGE ====== -->
<div class="coming-soon-section">
    <div class="coming-soon-card">
        <div class="coming-soon-icon">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <circle cx="12" cy="12" r="10"/>
                <polyline points="12,6 12,12 16,14"/>
            </svg>
        </div>
        <h2>DCA Coming Soon</h2>
        <p>Dollar Cost Averaging strategies are under development. This feature will allow you to:</p>
        <ul class="feature-list">
            <li>Set up automated recurring investments</li>
            <li>Reduce impact of market volatility</li>
            <li>Build positions over time with scheduled buys</li>
            <li>Choose from multiple DCA strategies</li>
        </ul>
        <div class="notify-section">
            <p><strong>Get notified when DCA launches:</strong></p>
            <form class="notify-form">
                <input type="email" placeholder="Enter your email" class="notify-input" required>
                <button type="submit" class="btn btn-primary">Notify Me</button>
            </form>
        </div>
    </div>
</div>

<style>
.coming-soon-section {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 400px;
}

.coming-soon-card {
    background: var(--bg-card);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 3rem;
    text-align: center;
    max-width: 500px;
    width: 100%;
}

.coming-soon-icon {
    margin: 0 auto 2rem;
    width: 64px;
    height: 64px;
    color: var(--primary);
}

.coming-soon-card h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.75rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1rem;
}

.coming-soon-card p {
    color: var(--text-muted);
    margin-bottom: 2rem;
    line-height: 1.6;
}

.feature-list {
    text-align: left;
    margin: 2rem 0;
    padding-left: 1.5rem;
}

.feature-list li {
    color: var(--text-secondary);
    margin-bottom: 0.5rem;
    line-height: 1.6;
}

.notify-section {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid var(--border-light);
}

.notify-section p {
    margin-bottom: 1rem;
    color: var(--text-primary);
    font-weight: 600;
}

.notify-form {
    display: flex;
    gap: 0.75rem;
    justify-content: center;
}

.notify-input {
    flex: 1;
    max-width: 250px;
    padding: 0.75rem;
    border: 1.5px solid var(--border);
    border-radius: 8px;
    background: var(--bg-secondary);
    color: var(--text-primary);
    font-size: 0.875rem;
}

.notify-input:focus {
    outline: none;
    border-color: var(--primary);
}
</style>