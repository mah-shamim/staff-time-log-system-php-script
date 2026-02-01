<?php
require_once 'config.php';

if (!is_logged_in() || !is_admin()) {
    redirect('login.php');
}

// Get all staff
$staff_query = "SELECT id, CONCAT(first_name, ' ', last_name) AS name, staff_code, email FROM staff";
$staff_result = $conn->query($staff_query);

// Get all time logs with location
$logs_query = "SELECT t.*, CONCAT(s.first_name, ' ', s.last_name) AS staff_name 
               FROM time_logs t 
               JOIN staff s ON t.staff_id = s.id 
               ORDER BY t.created_at DESC";
$logs_result = $conn->query($logs_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index.php" class="logo"><?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <span>Welcome, Admin</span>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card">
                <h1 class="card-title">Admin Dashboard</h1>
                <p>Manage staff and view all time logs</p>
            </div>
            
            <div class="card">
                <h2 class="card-title">All Staff Members</h2>
                
                <?php if ($staff_result->num_rows > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Staff Code</th>
                                    <th>Email</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($staff = $staff_result->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Name"><?php echo $staff['name']; ?></td>
                                        <td data-label="Staff Code"><?php echo $staff['staff_code']; ?></td>
                                        <td data-label="Email"><?php echo $staff['email']; ?></td>
                                        <td data-label="Actions">
                                            <a href="staff_logs.php?id=<?php echo $staff['id']; ?>" class="btn btn-green">View Logs</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No staff members found.</p>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2 class="card-title">All Time Logs</h2>
                
                <?php if ($logs_result->num_rows > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Staff</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Activity</th>
                                    <th>Location</th>
                                    <th>Browser</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = $logs_result->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Staff"><?php echo $log['staff_name']; ?></td>
                                        <td data-label="Date"><?php echo date('M j, Y', strtotime($log['log_date'])); ?></td>
                                        <td data-label="Time"><?php echo date('h:i A', strtotime($log['log_time'])); ?></td>
                                        <td data-label="Activity">
                                            <?php 
                                            switch ($log['activity_type']) {
                                                case 'resumption': echo 'Office Resumption'; break;
                                                case 'break': echo 'Break Time'; break;
                                                case 'closing': echo 'Office Closing'; break;
                                            }
                                            ?>
                                        </td>
                                        <td data-label="Location"><?php echo $log['location'] ?? 'Not recorded'; ?></td>
                                        <td data-label="Browser" title="<?php echo htmlspecialchars($log['browser_info']); ?>">
                                            <?php echo substr($log['browser_info'], 0, 20) . '...'; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No time logs found.</p>
                <?php endif; ?>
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