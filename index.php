<?php
require_once __DIR__.'/config.php';

if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin');
    } else {
        redirect('dashboard');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index" class="logo"><?php echo SITE_NAME; ?></a>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card login-container">
                <h1 class="card-title">Welcome to HITS</h1>
                <p>Proceed to login to access your time log platform</p>
                <div style="margin-top: 2rem;">
                    <a href="login" class="btn">Staff Login</a>
                    <a href="signup" class="btn btn-green" style="margin-left: 1rem;">Staff Signup</a>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> HITS Time Log Platform. Created by Haque IT Solution.</p>
        </div>
    </footer>
</body>
</html>