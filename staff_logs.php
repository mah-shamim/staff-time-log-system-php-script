<?php
require_once __DIR__.'/config.php';

if (!is_logged_in() || !is_admin()) {
    redirect('login');
}

if (!isset($_GET['id'])) {
    redirect('admin');
}

$staff_id = (int)$_GET['id'];

// Get staff details
$stmt = $conn->prepare("SELECT CONCAT(first_name, ' ', last_name) AS name FROM staff WHERE id = ?");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    redirect('admin');
}

$staff = $result->fetch_assoc();
$stmt->close();

// Get staff logs with location
$stmt = $conn->prepare("SELECT * FROM time_logs WHERE staff_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$logs_result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $staff['name']; ?>'s Logs - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index" class="logo"><?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <a href="admin">Back to Admin</a>
                <a href="logout">Logout</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card">
                <h1 class="card-title"><?php echo $staff['name']; ?>'s Time Logs</h1>
                <a href="admin" class="btn">Back to Admin Dashboard</a>
            </div>
            
            <div class="card">
                <?php if ($logs_result->num_rows > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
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
                    <p>No time logs found for this staff member.</p>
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
<?php $stmt->close(); ?>