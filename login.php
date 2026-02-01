<?php
require_once __DIR__.'/config.php';

if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin');
    } else {
        redirect('dashboard');
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $staff_code = sanitize($_POST['staff_code']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT id, first_name, last_name, password, is_admin FROM staff WHERE staff_code = ?");
    $stmt->bind_param("s", $staff_code);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $staff = $result->fetch_assoc();
        
        if (password_verify($password, $staff['password'])) {
            $_SESSION['staff_id'] = $staff['id'];
            $_SESSION['staff_name'] = $staff['first_name'] . ' ' . $staff['last_name'];
            $_SESSION['is_admin'] = $staff['is_admin'];
            
            if ($staff['is_admin']) {
                redirect('admin');
            } else {
                redirect('dashboard');
            }
        } else {
            $error = 'Invalid staff code or password';
        }
    } else {
        $error = 'Invalid staff code or password';
    }
    
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index" class="logo"><?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <a href="index">Home</a>
                <a href="signup">Signup</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card login-container">
                <h1 class="card-title">Staff Login</h1>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form action="login" method="POST">
                    <div class="form-group">
                        <label for="staff_code">Staff Code</label>
                        <input type="text" id="staff_code" name="staff_code" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn">Login</button>
                </form>
                
                <p style="margin-top: 1rem;">Don't have an account? <a href="signup">Sign up here</a></p>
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