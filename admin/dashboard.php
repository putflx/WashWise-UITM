
<?php
session_start();

require_once "../config/database.php";

// Admin access only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Dashboard statistics
$totalStudents = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'student'"
)->fetch_assoc()['total'];

$totalMachines = $conn->query(
    "SELECT COUNT(*) AS total FROM machines"
)->fetch_assoc()['total'];

$totalBookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings"
)->fetch_assoc()['total'];

$pendingBookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings WHERE status = 'pending'"
)->fetch_assoc()['total'];

// Recent bookings
$recentBookings = $conn->query("
    SELECT bookings.id, users.name, machines.machine_name,
           bookings.start_time, bookings.end_time, bookings.status
    FROM bookings
    JOIN users ON bookings.user_id = users.id
    JOIN machines ON bookings.machine_id = machines.id
    ORDER BY bookings.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | WASHWISE@UITM</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            margin: 0;
            background: #f3f8fc;
            font-family: Arial, sans-serif;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            background: #073b70;
            color: white;
            position: fixed;
            padding: 25px 18px;
        }

        .sidebar img {
            width: 170px;
            display: block;
            margin: 0 auto 25px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #079bd3;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            height: 100%;
        }

        .stat-card h2 {
            color: #073b70;
            font-weight: bold;
        }

        .stat-card p {
            color: #718096;
            margin-bottom: 8px;
        }

        .table-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-top: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .table thead {
            background: #eaf6fc;
        }

        .logout {
            background: #dc3545;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 190px;
            }

            .main-content {
                margin-left: 190px;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <img src="../assets/image/washwise-logo.webp" alt="WASHWISE Logo">

    <h6 class="text-center mb-4">ADMIN PANEL</h6>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="students.php">Manage Students</a>
    <a href="machines.php">Manage Machines</a>
    <a href="bookings.php">Manage Bookings</a>
    <a href="reports.php">Reports</a>

    <a href="../logout.php" class="logout">Logout</a>

</div>

<div class="main-content">

    <div class="topbar">
        <div>
            <h3 class="mb-1">Admin Dashboard</h3>
            <p class="text-muted mb-0">WASHWISE@UITM Management System</p>
        </div>

        <div>
            Welcome, <strong>
                <?php echo htmlspecialchars($_SESSION['name']); ?>
            </strong>
        </div>
    </div>

    <h4 class="mb-3">Dashboard Overview</h4>

    <div class="row g-4">

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <p>Total Students</p>
                <h2><?php echo $totalStudents; ?></h2>
                <small>Registered students</small>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <p>Total Machines</p>
                <h2><?php echo $totalMachines; ?></h2>
                <small>Washers and dryers</small>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <p>Total Bookings</p>
                <h2><?php echo $totalBookings; ?></h2>
                <small>All laundry bookings</small>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="stat-card">
                <p>Pending Bookings</p>
                <h2><?php echo $pendingBookings; ?></h2>
                <small>Waiting for action</small>
            </div>
        </div>

    </div>

    <div class="table-card">

        <h5 class="mb-3">Recent Bookings</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Student</th>
                        <th>Machine</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($recentBookings && $recentBookings->num_rows > 0): ?>

                    <?php while ($booking = $recentBookings->fetch_assoc()): ?>

                    <tr>
                        <td>#<?php echo $booking['id']; ?></td>

                        <td>
                            <?php echo htmlspecialchars($booking['name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($booking['machine_name']); ?>
                        </td>

                        <td>
                            <?php echo date('d/m/Y H:i', strtotime($booking['start_time'])); ?>
                        </td>

                        <td>
                            <?php echo date('d/m/Y H:i', strtotime($booking['end_time'])); ?>
                        </td>

                        <td>
                            <span class="badge bg-info">
                                <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                            </span>
                        </td>
                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No bookings available yet.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>
        </div>

    </div>

</div>

</body>
</html>
