<?php ob_start(); ?>

<div class="container">
    <h1 class="page-title">Security Settings</h1>
    
    <div class="card">
        <h2>Anti-Phishing Code</h2>
        <form method="POST" action="/security/anti-phishing">
            <?= Csrf::field() ?>
            <div class="form-group">
                <label for="antiPhishingCode">Anti-Phishing Code</label>
                <input type="text" id="antiPhishingCode" name="anti_phishing_code" class="form-control" 
                       value="<?= e($security['anti_phishing_code'] ?? '') ?>" placeholder="Enter your anti-phishing code">
            </div>
            <button type="submit" class="btn btn-primary">Save Code</button>
        </form>
    </div>
    
    <div class="card">
        <h2>Two-Factor Authentication (2FA)</h2>
        <p>Coming soon: Enable 2FA for extra security!</p>
    </div>
</div>

<?php
$content = ob_get_clean();
echo $content;
