<?php
require_once __DIR__.'/config.php';

if (is_logged_in()) {
    redirect('dashboard');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $middle_name = sanitize($_POST['middle_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $staff_code = sanitize($_POST['staff_code']);
    $authorization_code = sanitize($_POST['authorization_code']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || 
        empty($staff_code) || empty($authorization_code) || empty($password)) {
        $error = 'All fields are required except middle name';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } else {
        // Fetch authorization code from admin account
        $stmt = $conn->prepare("SELECT authorization_code FROM staff WHERE is_admin = 1 LIMIT 1");
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            $error = 'Admin account authorization code not found.';
        } else {
            $admin = $result->fetch_assoc();
            $admin_auth_code = $admin['authorization_code'];

            if ($authorization_code !== $admin_auth_code) {
                $error = 'Invalid authorization code.';
            } else {
                // Check if staff code or email already exists
                $stmt = $conn->prepare("SELECT id FROM staff WHERE staff_code = ? OR email = ?");
                $stmt->bind_param("ss", $staff_code, $email);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = 'Staff code or email already exists';
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Insert new staff
                    $stmt = $conn->prepare("INSERT INTO staff (first_name, middle_name, last_name, email, phone, staff_code, authorization_code, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssssss", $first_name, $middle_name, $last_name, $email, $phone, $staff_code, $authorization_code, $hashed_password);
                    
                    if ($stmt->execute()) {
                        $success = 'Registration successful! You can now login.';
                        // Clear form
                        $_POST = array();
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            }
        }
        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index" class="logo"><?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <a href="index">Home</a>
                <a href="login">Login</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card login-container">
                <h1 class="card-title">Staff Signup</h1>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form action="signup" method="POST">
                    <div class="form-group">
                        <label for="first_name">First Name</label>
                        <input type="text" id="first_name" name="first_name" class="form-control" 
                               value="<?php echo isset($_POST['first_name']) ? $_POST['first_name'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="middle_name">Middle Name (Optional)</label>
                        <input type="text" id="middle_name" name="middle_name" class="form-control" 
                               value="<?php echo isset($_POST['middle_name']) ? $_POST['middle_name'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name</label>
                        <input type="text" id="last_name" name="last_name" class="form-control" 
                               value="<?php echo isset($_POST['last_name']) ? $_POST['last_name'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control" 
                               value="<?php echo isset($_POST['phone']) ? $_POST['phone'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="staff_code">Staff Code<br><span style = "font-size: 10px; color: red; font-weight: 600;">Contact Your Administrator for a Valid Staff Code.</span></label>
                        <input type="text" id="staff_code" name="staff_code" class="form-control" 
                               value="<?php echo isset($_POST['staff_code']) ? $_POST['staff_code'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="authorization_code">Authorization Code<br><span style = "font-size: 10px; color: red; font-weight: 600;">Contact Your Administrator for Authorization Code.</span></label>
                        <input type="text" id="authorization_code" name="authorization_code" class="form-control" 
                               value="<?php echo isset($_POST['authorization_code']) ? $_POST['authorization_code'] : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password (min 8 characters)</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-green">Register</button>
                </form>
                
                <p style="margin-top: 1rem;">Already have an account? <a href="login">Login here</a></p>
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