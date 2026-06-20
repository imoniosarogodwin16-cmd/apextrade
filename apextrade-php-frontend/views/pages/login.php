<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <div class="nav-logo" style="justify-content: center; margin-bottom: 1.5rem;">
                <div class="nav-logo-icon">A</div>
                <span>ApexTrade</span>
            </div>
            <h1>Log in</h1>
            <p class="auth-subtitle">Welcome back! Enter your details below.</p>
        </div>
        
        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                <strong>Error:</strong> <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="/apextrade/apextrade-php-frontend/public/login">
            <?= Csrf::field() ?>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    value="<?= e($old['email'] ?? '') ?>"
                    required 
                    aria-describedby="email-error"
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="error-message" id="email-error"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    required
                    aria-describedby="password-error"
                >
                <?php if (isset($errors['password'])): ?>
                    <div class="error-message" id="password-error"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Log in</button>
        </form>
        
        <p class="auth-footer">
            Don't have an account? <a href="<?= url('register') ?>">Sign up</a>
        </p>
    </div>
</div>

<?php 
Session::remove('old');
Session::remove('errors');
?>
