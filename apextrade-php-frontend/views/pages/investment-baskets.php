<?php
$user = Session::get('user') ?? [];
$firstName = e($user['first_name'] ?? $user['username'] ?? 'Investor');
?>

<!-- ====== PAGE HEADER ====== -->
<div class="dash-header">
    <div class="dash-greeting">
        <h1>Thematic Investment Baskets</h1>
        <div class="dash-greeting-meta">
            <span class="dash-date">Diversified portfolios for different market themes</span>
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
                <rect x="3" y="3" width="18" height="18" rx="2"/>
                <path d="M9 3v18"/>
                <path d="M21 9H3"/>
            </svg>
        </div>
        <h2>Thematic Baskets Coming Soon</h2>
        <p>Curated investment baskets are under development. This feature will offer:</p>
        <ul class="feature-list">
            <li><strong>DeFi Basket:</strong> Top decentralized finance protocols</li>
            <li><strong>Layer 1 Basket:</strong> Leading blockchain platforms</li>
            <li><strong>Gaming & NFT Basket:</strong> Metaverse and gaming tokens</li>
            <li><strong>AI & Tech Basket:</strong> AI-powered blockchain projects</li>
            <li><strong>Green Energy Basket:</strong> Eco-friendly crypto projects</li>
        </ul>
        <div class="basket-preview-grid">
            <div class="basket-preview">
                <h4>🏦 DeFi Leaders</h4>
                <p>Uniswap, Aave, Compound, MakerDAO</p>
                <span class="preview-tag">12.5% Expected APY</span>
            </div>
            <div class="basket-preview">
                <h4>🎮 Gaming & Metaverse</h4>
                <p>Axie Infinity, Sandbox, Decentraland</p>
                <span class="preview-tag">High Growth Potential</span>
            </div>
            <div class="basket-preview">
                <h4>🌱 Green Crypto</h4>
                <p>Algorand, Cardano, Tezos, Polygon</p>
                <span class="preview-tag">Eco-Friendly</span>
            </div>
        </div>
        <div class="notify-section">
            <p><strong>Be first to access our curated baskets:</strong></p>
            <form class="notify-form">
                <input type="email" placeholder="Enter your email" class="notify-input" required>
                <button type="submit" class="btn btn-primary">Get Early Access</button>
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
    max-width: 700px;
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
    max-width: 500px;
    margin-left: auto;
    margin-right: auto;
}

.feature-list li {
    color: var(--text-secondary);
    margin-bottom: 0.75rem;
    line-height: 1.6;
}

.basket-preview-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin: 2rem 0;
}

.basket-preview {
    background: var(--bg-secondary);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 1.5rem;
    text-align: center;
}

.basket-preview h4 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
}

.basket-preview p {
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-bottom: 1rem;
    line-height: 1.4;
}

.preview-tag {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    background: rgba(102,126,234,0.1);
    color: var(--primary);
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
}

.notify-section {
    margin-top: 3rem;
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
    flex-wrap: wrap;
}

.notify-input {
    flex: 1;
    max-width: 250px;
    min-width: 200px;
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