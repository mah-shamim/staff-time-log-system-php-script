<?php
require_once __DIR__.'/config.php';

if (!is_logged_in()) {
    redirect('login');
}

if (is_admin()) {
    redirect('admin');
}

// Improved function to get location from IP using a geolocation API
function getLocationFromIP($ip) {
    // First check our predefined internal IPs
    $internalLocations = [
        '127.0.0.1' => 'Head Office',
        '192.168.1.1' => 'Main Branch',
        '192.168.1.2' => 'East Wing',
        '192.168.1.3' => 'West Wing',
        '10.0.0.1' => 'Remote Office'
    ];
    
    if (array_key_exists($ip, $internalLocations)) {
        return $internalLocations[$ip];
    }
    
    // For external IPs, use an API service (ipinfo.io in this example)
    $access_token = 'cfdd9bd0c1647d'; // Get one from ipinfo.io
    $url = "https://ipinfo.io/{$ip}?token={$access_token}";
    
    try {
        $response = file_get_contents($url);
        if ($response !== false) {
            $details = json_decode($response, true);
            
            // Format the location information
            $locationParts = [];
            if (!empty($details['city'])) $locationParts[] = $details['city'];
            if (!empty($details['region'])) $locationParts[] = $details['region'];
            if (!empty($details['country'])) $locationParts[] = $details['country'];
            
            if (!empty($locationParts)) {
                return implode(', ', $locationParts);
            }
            
            // Fallback to organization if available
            if (!empty($details['org'])) {
                return preg_replace('/^AS\d+\s*/', '', $details['org']);
            }
        }
    } catch (Exception $e) {
        error_log("IP geolocation failed: " . $e->getMessage());
    }
    
    // Final fallback - return the IP itself if we can't determine location
    return $ip;
}

$success = '';

// Handle time log submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activity_type = sanitize($_POST['activity_type']);
    $description = '';
    
    switch ($activity_type) {
        case 'resumption':
            $description = 'Staff resumed work';
            break;
        case 'break':
            $description = 'Staff went for break';
            break;
        case 'closing':
            $description = 'Staff closed for the day';
            break;
    }
    
    // Get browser info and location
    $browser_info = $_SERVER['HTTP_USER_AGENT'];
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $location = getLocationFromIP($ip_address);
    $log_time = date('H:i:s');
    $log_date = date('Y-m-d');
    
    // Verify database connection
    if (!$conn) {
        die("Database connection failed: " . mysqli_connect_error());
    }
    
    $sql = "INSERT INTO time_logs (staff_id, activity_type, description, log_time, log_date, browser_info, ip_address, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("Prepare failed: " . $conn->error);
    }
    
    $bind_result = $stmt->bind_param("isssssss", $_SESSION['staff_id'], $activity_type, $description, $log_time, $log_date, $browser_info, $ip_address, $location);
    if ($bind_result === false) {
        die("Bind failed: " . $stmt->error);
    }
    
    if ($stmt->execute()) {
        $success = 'Time logged successfully!';
    } else {
        $success = 'Error logging time: ' . $stmt->error;
    }
    
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="index" class="logo"><?php echo SITE_NAME; ?></a>
            <div class="nav-links">
                <span>Welcome, <?php echo $_SESSION['staff_name']; ?></span>
                <a href="logout">Logout</a>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="card">
                <h1 class="card-title">Hello <?php echo $_SESSION['staff_name']; ?>, Welcome to your HITS Time Log Platform</h1>
                <p>Created by Haque IT Solution</p>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="dashboard-actions">
                    <form action="dashboard" method="POST">
                        <input type="hidden" name="activity_type" value="resumption">
                        <button type="submit" class="btn">Log Office Resumption</button>
                        <p>Current time: <?php echo date('h:i:s A'); ?></p>
                    </form>
                    
                    <form action="dashboard" method="POST">
                        <input type="hidden" name="activity_type" value="break">
                        <button type="submit" class="btn btn-green">Log Break Time</button>
                        <p>Current time: <?php echo date('h:i:s A'); ?></p>
                    </form>
                    
                    <form action="dashboard" method="POST">
                        <input type="hidden" name="activity_type" value="closing">
                        <button type="submit" class="btn">Log Office Closing</button>
                        <p>Current time: <?php echo date('h:i:s A'); ?></p>
                    </form>
                </div>
            </div>
            
            <div class="card">
                <h2 class="card-title">Your Recent Time Logs</h2>
                
                <?php
                $stmt = $conn->prepare("SELECT * FROM time_logs WHERE staff_id = ? ORDER BY created_at DESC LIMIT 10");
                $stmt->bind_param("i", $_SESSION['staff_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Activity</th>
                                    <th>Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = $result->fetch_assoc()): ?>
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
                                        <td data-label="Location"><?php echo htmlspecialchars($log['location']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No time logs found.</p>
                <?php endif; ?>
                
                <?php $stmt->close(); ?>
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