<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'ApexTrade - Copy Trading Platform') ?></title>
    <?= Csrf::metaTag() ?>
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="guest-layout">
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?= url('') ?>" class="nav-logo">
                <div class="nav-logo-icon">A</div>
                <span>ApexTrade</span>
            </a>
        </div>
    </nav>
    
    <main class="container">
        <?php if (Session::has('success')): ?>
            <div class="alert alert-success">
                <?= e(Session::get('success')) ?>
                <?php Session::remove('success'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (Session::has('errors')): ?>
            <?php $errors = Session::get('errors'); ?>
            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-error">
                    <?= e($errors['general']) ?>
                </div>
            <?php endif; ?>
            <?php Session::remove('errors'); ?>
        <?php endif; ?>
        
        <?= $content ?? '' ?>
    </main>
    
    <?php View::component('footer'); ?>
    
    <div id="toast-container"></div>
    
    <script src="/apextrade/apextrade-php-frontend/public/assets/js/components/toast.js"></script>
</body>
</html>
