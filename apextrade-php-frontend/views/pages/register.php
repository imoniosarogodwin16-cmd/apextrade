<?php
use App\Helpers\CountriesHelper;
$countries = CountriesHelper::getCountries();
?>
<div class="auth-container">
    <div class="auth-card">
        <div class="auth-header">
            <div class="nav-logo" style="justify-content: center; margin-bottom: 1.5rem;">
                <div class="nav-logo-icon">A</div>
                <span>ApexTrade</span>
            </div>
            <h1>Create Account</h1>
            <p class="auth-subtitle">Sign up to get started with copy trading.</p>
        </div>
        
        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error" style="margin-bottom: 1.5rem;">
                <strong>Error:</strong> <?= e($errors['general']) ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="<?= url('register') ?>">
            <?= Csrf::field() ?>
            
            <div style="display: grid; grid-template-columns: 1fr; gap: 1.25rem; margin-bottom: 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            value="<?= e($old['first_name'] ?? '') ?>"
                            required
                        >
                        <?php if (isset($errors['first_name'])): ?>
                            <div class="error-message"><?= e($errors['first_name']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="middle_name">Middle Name (Optional)</label>
                        <input 
                            type="text" 
                            id="middle_name" 
                            name="middle_name" 
                            value="<?= e($old['middle_name'] ?? '') ?>"
                        >
                        <?php if (isset($errors['middle_name'])): ?>
                            <div class="error-message"><?= e($errors['middle_name']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input 
                        type="text" 
                        id="last_name" 
                        name="last_name" 
                        value="<?= e($old['last_name'] ?? '') ?>"
                        required
                    >
                    <?php if (isset($errors['last_name'])): ?>
                        <div class="error-message"><?= e($errors['last_name']) ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        value="<?= e($old['username'] ?? '') ?>"
                        required 
                        placeholder="Choose a username"
                    >
                    <?php if (isset($errors['username'])): ?>
                        <div class="error-message"><?= e($errors['username']) ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?= e($old['email'] ?? '') ?>"
                        required 
                        placeholder="you@example.com"
                    >
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-message"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input 
                        type="text" 
                        id="phone" 
                        name="phone" 
                        value="<?= e($old['phone'] ?? '') ?>"
                        required
                    >
                    <?php if (isset($errors['phone'])): ?>
                        <div class="error-message"><?= e($errors['phone']) ?></div>
                    <?php endif; ?>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem;">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender" required style="width: 100%; padding: 0.875rem; border-radius: 0.5rem; border: 1px solid var(--border); font-size: 1rem; font-family: inherit;">
                            <option value="">Select</option>
                            <option value="male" <?= (isset($old['gender']) && $old['gender'] === 'male') ? 'selected' : '' ?>>Male</option>
                            <option value="female" <?= (isset($old['gender']) && $old['gender'] === 'female') ? 'selected' : '' ?>>Female</option>
                            <option value="other" <?= (isset($old['gender']) && $old['gender'] === 'other') ? 'selected' : '' ?>>Other</option>
                        </select>
                        <?php if (isset($errors['gender'])): ?>
                            <div class="error-message"><?= e($errors['gender']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="country">Country</label>
                        <select id="country" name="country" required style="width: 100%; padding: 0.875rem; border-radius: 0.5rem; border: 1px solid var(--border); font-size: 1rem; font-family: inherit;">
                            <option value="">Select country</option>
                            <?php foreach ($countries as $country): ?>
                                <option value="<?= e($country) ?>" <?= (isset($old['country']) && $old['country'] === $country) ? 'selected' : '' ?>>
                                    <?= e($country) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['country'])): ?>
                            <div class="error-message"><?= e($errors['country']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        minlength="8"
                        required
                        placeholder="Create a secure password"
                    >
                    <?php if (isset($errors['password'])): ?>
                        <div class="error-message"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                    <p class="form-help">At least 8 characters</p>
                </div>
                
                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input 
                        type="password" 
                        id="password_confirmation" 
                        name="password_confirmation" 
                        minlength="8"
                        required
                        placeholder="Re-type your password"
                    >
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%;">Create Account</button>
        </form>
        
        <p class="auth-footer">
            Already have an account? <a href="<?= url('login') ?>">Sign In</a>
        </p>
    </div>
</div>

<?php 
Session::remove('old');
Session::remove('errors');
?>
