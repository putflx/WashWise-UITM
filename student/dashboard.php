<?php
session_start();

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
    header("Location: ../login.php");
    exit();
}

// DATABASE CONNECTION
require_once __DIR__ . "/../config/database.php";

$name = htmlspecialchars($_SESSION["name"]);
$userId = (int) $_SESSION["user_id"];

// COUNT AVAILABLE WASHING MACHINES
$availableWashers = $conn->query("
    SELECT COUNT(*) AS total
    FROM machines
    WHERE machine_type = 'washer'
    AND status = 'available'
")->fetch_assoc()['total'];

// COUNT AVAILABLE DRYERS
$availableDryers = $conn->query("
    SELECT COUNT(*) AS total
    FROM machines
    WHERE machine_type = 'dryer'
    AND status = 'available'
")->fetch_assoc()['total'];

// COUNT STUDENT BOOKINGS
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM bookings
    WHERE user_id = ?
");

$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($myBookings);
$stmt->fetch();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard | WASHWISE AI</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4faff;
    color: #183b56;
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    background: white;
    padding: 20px;
    box-shadow: 2px 0 15px rgba(0,0,0,0.04);
}

.logo {
    text-align: center;
    margin-bottom: 35px;
}

.logo img {
    width: 190px;
    height: 120px;
    object-fit: contain;
}

.sidebar a {
    display: block;
    text-decoration: none;
    color: #526b80;
    padding: 15px;
    margin-bottom: 10px;
    border-radius: 9px;
    font-size: 14px;
}

.sidebar a.active,
.sidebar a:hover {
    background: #e5f6ff;
    color: #087db5;
}

/* MAIN CONTENT */

.main {
    margin-left: 250px;
    padding: 35px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.topbar h2 {
    color: #183b56;
}

.topbar p {
    color: #8295a5;
    margin-top: 8px;
    font-size: 13px;
}

.profile {
    background: white;
    padding: 13px 20px;
    border-radius: 10px;
    color: #087db5;
    font-weight: bold;
}

/* WELCOME */

.welcome {
    background: linear-gradient(120deg, #087db5, #48c6e8);
    color: white;
    padding: 35px;
    border-radius: 16px;
    margin-bottom: 30px;
}

.welcome h2 {
    margin-bottom: 12px;
}

.welcome p {
    font-size: 14px;
    line-height: 1.7;
}

/* STATISTICS */

.cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.card .icon {
    font-size: 30px;
    margin-bottom: 15px;
}

.card h3 {
    font-size: 28px;
    color: #0799c9;
    margin-bottom: 8px;
}

.card p {
    font-size: 13px;
    color: #8295a5;
}

/* QUICK ACTIONS */

.section-title {
    margin-bottom: 20px;
}

.actions {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.action-card {
    background: white;
    padding: 25px;
    border-radius: 14px;
}

.action-card h3 {
    margin-bottom: 12px;
    font-size: 17px;
}

.action-card p {
    color: #8295a5;
    font-size: 13px;
    line-height: 1.7;
}

.action-card a {
    display: inline-block;
    margin-top: 18px;
    background: #087db5;
    color: white;
    padding: 11px 18px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
}

.action-card a:hover {
    background: #05638f;
}

/* RESPONSIVE */

@media(max-width: 800px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .cards,
    .actions {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">

        <img src="../assets/image/washwise-logo.webp"
             alt="WASHWISE AI Logo">

    </div>

    <a href="dashboard.php" class="active">
        🏠 Dashboard
    </a>

    <a href="../booking.php">
        🧺 Laundry Booking
    </a>

    <a href="../history.php">
        📅 Booking History
    </a>

    <a href="../notifications.php">
        🔔 Notifications
    </a>

    <a href="../logout.php">
        🚪 Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">

        <div>

            <h2>Student Dashboard</h2>

            <p>Manage your laundry activities here.</p>

        </div>

        <div class="profile">

            👤 <?php echo $name; ?>

        </div>

    </div>

    <!-- WELCOME -->

    <div class="welcome">

        <h2>
            Welcome back, <?php echo $name; ?>! 👋
        </h2>

        <p>
            Ready to make your laundry experience
            smarter and easier with WASHWISE AI?
        </p>

    </div>

    <!-- STATISTICS -->

    <div class="cards">

        <!-- AVAILABLE WASHING MACHINES -->

        <div class="card">

            <div class="icon">🧺</div>

            <h3>
                <?php echo (int) $availableWashers; ?>
            </h3>

            <p>Available Washing Machines</p>

        </div>

        <!-- AVAILABLE DRYERS -->

        <div class="card">

            <div class="icon">🌪️</div>

            <h3>
                <?php echo (int) $availableDryers; ?>
            </h3>

            <p>Available Dryers</p>

        </div>

        <!-- MY BOOKINGS -->

        <div class="card">

            <div class="icon">📅</div>

            <h3>
                <?php echo (int) $myBookings; ?>
            </h3>

            <p>My Bookings</p>

        </div>

    </div>

    <!-- QUICK ACTIONS -->

    <h2 class="section-title">Quick Actions</h2>

    <div class="actions">

        <!-- LAUNDRY BOOKING -->

        <div class="action-card">

            <h3>🧺 Book Laundry</h3>

            <p>
                Reserve your preferred washing machine
                and select your laundry time slot.
            </p>

            <a href="../booking.php">
                Book Now →
            </a>

        </div>

        <!-- AI RECOMMENDATION -->

        <div class="action-card">

            <h3>🤖 AI Time Recommendation</h3>

            <p>
                Get smart recommendations to find
                suitable laundry times.
            </p>

            <a href="#">
                Explore →
            </a>

        </div>

    </div>

</div>

</body>

</html>
