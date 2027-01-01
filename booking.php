<?php
session_start();

date_default_timezone_set('Asia/Kuala_Lumpur');

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'student') {
    header("Location: login.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];
$name = htmlspecialchars($_SESSION['name'] ?? 'Student');

$conn->query("SET time_zone = '+08:00'");

if (empty($_SESSION['booking_token'])) {
    $_SESSION['booking_token'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['booking_token'];

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function validDate($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);

    return $d && $d->format('Y-m-d') === $date;
}

$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

$selectedDate = $_GET['date'] ?? $today;

if (!validDate($selectedDate) ||
    $selectedDate < $today) {
    $selectedDate = $today;
}

$popup = $_SESSION['booking_popup'] ?? null;
unset($_SESSION['booking_popup']);

/* =========================================
   UPDATE ELAPSED BOOKINGS
========================================= */

$stmt = $conn->prepare("
    UPDATE bookings
    SET status = 'completed'
    WHERE status = 'confirmed'
    AND end_time <= ?
");

$stmt->bind_param("s", $now);
$stmt->execute();
$stmt->close();

/* =========================================
   PROCESS NEW BOOKING
========================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $machineId = (int) ($_POST['machine_id'] ?? 0);
    $bookingDate = $_POST['booking_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $duration = (int) ($_POST['duration'] ?? 0);

    $transactionStarted = false;

    try {

        if (!hash_equals(
            $token,
            $_POST['csrf_token'] ?? ''
        )) {
            throw new Exception(
                "Invalid request. Please try again."
            );
        }

        if ($machineId <= 0 ||
            !validDate($bookingDate) ||
            !preg_match(
                '/^(?:[01]\d|2[0-3]):(?:00|30)$/',
                $startTime
            ) ||
            !in_array($duration, [30, 60, 90], true)) {

            throw new Exception(
                "Please complete all booking details correctly."
            );
        }

        $start = new DateTime(
            $bookingDate . ' ' . $startTime
        );

        $end = clone $start;
        $end->modify("+$duration minutes");

        if ($start <= new DateTime()) {
            throw new Exception(
                "Please select a future time slot."
            );
        }

        if ($end > new DateTime(
            $bookingDate . ' 00:00:00 +1 day'
        )) {
            throw new Exception(
                "Your booking must end by midnight."
            );
        }

        $startDateTime = $start->format('Y-m-d H:i:s');
        $endDateTime = $end->format('Y-m-d H:i:s');

        $conn->begin_transaction();
        $transactionStarted = true;

        /* Lock machine to prevent concurrent bookings */

        $stmt = $conn->prepare("
            SELECT id, machine_name, status
            FROM machines
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->bind_param("i", $machineId);
        $stmt->execute();

        $machine = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$machine ||
            $machine['status'] !== 'available') {

            throw new Exception(
                "This machine is currently unavailable."
            );
        }

        /* Check overlapping bookings */

        $stmt = $conn->prepare("
            SELECT id
            FROM bookings
            WHERE machine_id = ?
            AND status IN ('pending', 'confirmed')
            AND start_time < ?
            AND end_time > ?
            LIMIT 1
        ");

        $stmt->bind_param(
            "iss",
            $machineId,
            $endDateTime,
            $startDateTime
        );

        $stmt->execute();

        $conflict = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($conflict) {
            throw new Exception(
                "This machine is already reserved during "
                . "your selected time. Please choose "
                . "another available slot."
            );
        }

        /* Save booking */

        $stmt = $conn->prepare("
            INSERT INTO bookings
            (user_id, machine_id, start_time,
             end_time, status)
            VALUES (?, ?, ?, ?, 'confirmed')
        ");

        $stmt->bind_param(
            "iiss",
            $userId,
            $machineId,
            $startDateTime,
            $endDateTime
        );

        $stmt->execute();

        $bookingId = $conn->insert_id;
        $stmt->close();

        /* Save notification */

        $message = "Your booking for "
            . $machine['machine_name']
            . " on "
            . $start->format('d M Y')
            . " from "
            . $start->format('h:i A')
            . " to "
            . $end->format('h:i A')
            . " has been confirmed.";

        $sendAt = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            INSERT INTO notifications
            (user_id, booking_id, message,
             send_at, is_read)
            VALUES (?, ?, ?, ?, 0)
        ");

        $stmt->bind_param(
            "iiss",
            $userId,
            $bookingId,
            $message,
            $sendAt
        );

        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $transactionStarted = false;

        $_SESSION['booking_popup'] = [
            'type' => 'success',
            'title' => 'Booking Confirmed!',
            'machine' => $machine['machine_name'],
            'date' => $start->format('d M Y'),
            'start' => $start->format('h:i A'),
            'end' => $end->format('h:i A'),
            'duration' => $duration
        ];

    } catch (Throwable $e) {

        if ($transactionStarted) {
            $conn->rollback();
        }

        $message = $e instanceof mysqli_sql_exception
            ? "Unable to process booking. Please try again."
            : $e->getMessage();

        $_SESSION['booking_popup'] = [
            'type' => 'error',
            'title' => 'Booking Unsuccessful',
            'message' => $message
        ];
    }

    $redirectDate = validDate($bookingDate)
        ? $bookingDate
        : $today;

    header(
        "Location: booking.php?date="
        . urlencode($redirectDate)
    );

    exit();
}

/* =========================================
   GET MACHINE DATA
========================================= */

$machines = [];

$result = $conn->query("
    SELECT id, machine_name, machine_type, status
    FROM machines
    ORDER BY machine_type DESC, machine_name ASC
");

while ($row = $result->fetch_assoc()) {
    $machines[] = $row;
}

/* =========================================
   GET DAILY BOOKING SCHEDULE
========================================= */

$dayStart = $selectedDate . ' 00:00:00';

$dayEnd = date(
    'Y-m-d H:i:s',
    strtotime($dayStart . ' +1 day')
);

$stmt = $conn->prepare("
    SELECT machine_id, start_time, end_time, status
    FROM bookings
    WHERE start_time < ?
    AND end_time > ?
    AND status IN (
        'pending',
        'confirmed',
        'completed'
    )
    ORDER BY start_time ASC
");

$stmt->bind_param("ss", $dayEnd, $dayStart);
$stmt->execute();

$result = $stmt->get_result();

$schedules = [];

while ($row = $result->fetch_assoc()) {

    $schedules[$row['machine_id']][] = [
        'start' => $row['start_time'],
        'end' => $row['end_time'],
        'status' => $row['status']
    ];
}

$stmt->close();

/* =========================================
   CALCULATE MACHINE STATUS
========================================= */

$availableWashers = 0;
$availableDryers = 0;
$machineData = [];

foreach ($machines as &$machine) {

    $id = $machine['id'];

    $bookings = $schedules[$id] ?? [];

    $displayStatus = $machine['status'];

    $nextBooking = null;
    $currentBooking = null;

    foreach ($bookings as $booking) {

        if ($booking['status'] === 'completed') {
            continue;
        }

        if ($selectedDate === $today &&
            $booking['start'] <= $now &&
            $booking['end'] > $now) {

            $currentBooking = $booking;
        }

        if ($booking['start'] > $now &&
            $nextBooking === null) {

            $nextBooking = $booking;
        }
    }

    if ($machine['status'] === 'available') {

        if ($currentBooking) {
            $displayStatus = 'in-use';
        } elseif ($nextBooking) {
            $displayStatus = 'reserved';
        } else {
            $displayStatus = 'available';
        }

        if ($selectedDate === $today &&
            !$currentBooking) {

            if ($machine['machine_type'] === 'washer') {
                $availableWashers++;
            } else {
                $availableDryers++;
            }
        }
    }

    $machine['display_status'] = $displayStatus;
    $machine['schedule'] = $bookings;
    $machine['current_booking'] = $currentBooking;
    $machine['next_booking'] = $nextBooking;

    $machineData[$id] = [
        'name' => $machine['machine_name'],
        'status' => $machine['status'],
        'bookings' => array_values(
            array_filter(
                $bookings,
                function ($booking) {
                    return in_array(
                        $booking['status'],
                        ['pending', 'confirmed'],
                        true
                    );
                }
            )
        )
    ];
}

unset($machine);

$statusLabels = [
    'available' => 'Available',
    'reserved' => 'Reserved',
    'in-use' => 'In Use',
    'unavailable' => 'Unavailable',
    'maintenance' => 'Maintenance'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Laundry Booking | WASHWISE AI</title>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --primary: #087db5;
    --secondary: #48c6e8;
    --dark: #183b56;
    --muted: #8295a5;
    --background: #f4faff;
    --white: #ffffff;
}

body {
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--dark);
}

/* SIDEBAR */

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    background: white;
    padding: 20px;
    box-shadow: 2px 0 15px rgba(0,0,0,0.04);
    overflow-y: auto;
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
    color: var(--primary);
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
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.topbar p {
    color: var(--muted);
    margin-top: 8px;
    font-size: 14px;
}

.profile {
    background: white;
    padding: 13px 20px;
    border-radius: 10px;
    color: var(--primary);
    font-weight: bold;
}

.banner {
    background: linear-gradient(
        120deg,
        var(--primary),
        var(--secondary)
    );
    padding: 35px;
    border-radius: 18px;
    color: white;
    margin-bottom: 25px;
}

.banner h1 {
    font-size: 30px;
    margin-bottom: 12px;
}

.banner p {
    line-height: 1.7;
    font-size: 14px;
}

/* DATE FILTER */

.filter-box {
    background: white;
    border-radius: 15px;
    padding: 22px;
    margin-bottom: 25px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.filter-box p {
    color: var(--muted);
    font-size: 13px;
    margin-top: 8px;
}

.date-filter {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* STATISTICS */

.statistics {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 24px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.stat-card h2 {
    color: var(--primary);
    font-size: 32px;
    margin: 10px 0;
}

.stat-card p {
    color: var(--muted);
    font-size: 13px;
}

/* LEGEND */

.legend {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    background: white;
    padding: 18px;
    border-radius: 12px;
    margin-bottom: 25px;
}

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: bold;
}

.available {
    background: #dcfce7;
    color: #15803d;
}

.reserved {
    background: #dbeafe;
    color: #1d4ed8;
}

.in-use {
    background: #ffedd5;
    color: #c2410c;
}

.unavailable {
    background: #fee2e2;
    color: #dc2626;
}

.maintenance {
    background: #fef3c7;
    color: #a16207;
}

/* MACHINE CARDS */

.section-title {
    margin: 30px 0 18px;
}

.section-title p {
    font-size: 13px;
    color: var(--muted);
    margin-top: 7px;
}

.machine-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(205px, 1fr));
    gap: 18px;
}

.machine-card {
    background: white;
    border-radius: 16px;
    padding: 22px;
    text-align: center;
    border: 2px solid transparent;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    transition: 0.2s;
}

.machine-card:hover {
    transform: translateY(-3px);
    border-color: #a9def2;
}

.machine-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 15px;
    color: var(--primary);
}

.machine-card h3 {
    font-size: 17px;
    margin-bottom: 12px;
}

.machine-card .badge {
    margin-bottom: 15px;
}

.machine-info {
    font-size: 12px;
    line-height: 1.7;
    color: #526b80;
    margin-bottom: 12px;
    min-height: 42px;
}

.schedule {
    border-top: 1px solid #e7edf3;
    padding-top: 14px;
    text-align: left;
    margin-top: 10px;
}

.schedule h4 {
    font-size: 12px;
    margin-bottom: 10px;
}

.schedule-item {
    background: #edf6ff;
    color: #24558a;
    padding: 9px;
    border-radius: 7px;
    font-size: 11px;
    margin-bottom: 6px;
}

.schedule-item.completed {
    background: #f1f5f9;
    color: #64748b;
}

.no-booking {
    font-size: 12px;
    color: #15803d;
    line-height: 1.6;
}

.select-machine {
    width: 100%;
    margin-top: 16px;
    padding: 10px;
    border: none;
    border-radius: 8px;
    background: #e5f6ff;
    color: var(--primary);
    font-weight: bold;
    cursor: pointer;
}

.select-machine:hover {
    background: var(--primary);
    color: white;
}

.select-machine:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
}

/* BOOKING FORM */

.booking-box {
    background: white;
    padding: 30px;
    border-radius: 18px;
    margin-top: 35px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.booking-box h2 {
    margin-bottom: 10px;
}

.description {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 10px;
}

input,
select {
    width: 100%;
    padding: 13px;
    border: 1px solid #d9e2ec;
    border-radius: 9px;
    background: white;
    color: var(--dark);
    font-size: 14px;
}

input:focus,
select:focus {
    outline: none;
    border-color: var(--primary);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
}

/* TIME SLOTS */

.time-slots {
    display: grid;
    grid-template-columns:
        repeat(auto-fill, minmax(95px, 1fr));
    gap: 10px;
    max-height: 330px;
    overflow-y: auto;
    padding: 3px;
}

.time-slot {
    padding: 13px 8px;
    border: 1px solid #bbdfc8;
    border-radius: 8px;
    background: #f0fdf4;
    color: #15803d;
    font-size: 12px;
    font-weight: bold;
    cursor: pointer;
}

.time-slot:hover {
    background: #dcfce7;
}

.time-slot.selected {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

.time-slot:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    border-color: #e2e8f0;
    cursor: not-allowed;
}

.time-slot.booked {
    background: #fee2e2;
    color: #dc2626;
    border-color: #fecaca;
}

.slot-note {
    color: var(--muted);
    font-size: 13px;
    margin-bottom: 15px;
    line-height: 1.7;
}

/* BOOKING SUMMARY */

.summary {
    background: #f0f9ff;
    border: 1px solid #d5ebf8;
    border-radius: 12px;
    padding: 22px;
    margin: 25px 0;
}

.summary h3 {
    margin-bottom: 18px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 10px 0;
    border-bottom: 1px solid #dbeaf4;
    font-size: 14px;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row span {
    color: #64748b;
}

.summary-row strong {
    text-align: right;
}

.confirm-btn,
.filter-btn {
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 9px;
    padding: 13px 20px;
    font-weight: bold;
    cursor: pointer;
}

.confirm-btn {
    width: 100%;
    font-size: 15px;
    padding: 16px;
}

.confirm-btn:hover,
.filter-btn:hover {
    background: #05638f;
}

.confirm-btn:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

.notice {
    background: #fff7ed;
    color: #9a3412;
    padding: 15px;
    border-radius: 9px;
    font-size: 13px;
    line-height: 1.7;
    margin-top: 20px;
}

.footer {
    text-align: center;
    font-size: 12px;
    color: var(--muted);
    margin-top: 35px;
}

/* RESPONSIVE */

@media(max-width: 1000px) {

    .statistics {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 800px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .form-row {
        grid-template-columns: 1fr;
    }

    .booking-box {
        padding: 20px;
    }

    .banner h1 {
        font-size: 25px;
    }

    .machine-grid {
        grid-template-columns:
            repeat(auto-fit, minmax(150px, 1fr));
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">

        <img src="assets/image/washwise-logo.webp"
             alt="WASHWISE AI Logo">

    </div>

    <a href="student/dashboard.php">
        🏠 Dashboard
    </a>

    <a href="booking.php" class="active">
        🧺 Laundry Booking
    </a>

    <a href="history.php">
        📅 Booking History
    </a>

    <a href="notifications.php">
        🔔 Notifications
    </a>

    <a href="logout.php">
        🚪 Logout
    </a>

</div>

<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">

        <div>
            <h2>Laundry Booking</h2>
            <p>Manage your laundry schedule easily.</p>
        </div>

        <div class="profile">
            👤 <?= $name ?>
        </div>

    </div>

    <div class="banner">

        <h1>🧺 Reserve Your Laundry Slot</h1>

        <p>
            Check machine availability, explore booking
            schedules and reserve your preferred time slot.
        </p>

    </div>

    <!-- DATE FILTER -->

    <div class="filter-box">

        <div>

            <h3>📅 Check Machine Schedule</h3>

            <p>
                Select a date to view reserved and
                available laundry slots.
            </p>

        </div>

        <form method="GET" class="date-filter">

            <input type="date"
                   name="date"
                   min="<?= $today ?>"
                   value="<?= escape($selectedDate) ?>"
                   required>

            <button type="submit" class="filter-btn">
                View
            </button>

        </form>

    </div>

    <!-- STATISTICS -->

    <div class="statistics">

        <?php if ($selectedDate === $today): ?>

        <div class="stat-card">

            <p>🧺 Washing Machines</p>

            <h2><?= $availableWashers ?></h2>

            <p>Available right now</p>

        </div>

        <div class="stat-card">

            <p>♨️ Dryers</p>

            <h2><?= $availableDryers ?></h2>

            <p>Available right now</p>

        </div>

        <?php else: ?>

        <div class="stat-card">

            <p>🧺 Operational Washing Machines</p>

            <h2>
                <?= count(array_filter(
                    $machines,
                    fn($m) =>
                        $m['machine_type'] === 'washer' &&
                        $m['status'] === 'available'
                )) ?>
            </h2>

            <p>Check individual time slots below</p>

        </div>

        <div class="stat-card">

            <p>♨️ Operational Dryers</p>

            <h2>
                <?= count(array_filter(
                    $machines,
                    fn($m) =>
                        $m['machine_type'] === 'dryer' &&
                        $m['status'] === 'available'
                )) ?>
            </h2>

            <p>Check individual time slots below</p>

        </div>

        <?php endif; ?>

        <div class="stat-card">

            <p>⚙️ Total Machines</p>

            <h2><?= count($machines) ?></h2>

            <p>Registered laundry machines</p>

        </div>

    </div>

    <!-- STATUS LEGEND -->

    <div class="legend">

        <span class="badge available">
            ● Available
        </span>

        <span class="badge reserved">
            ● Reserved
        </span>

        <span class="badge in-use">
            ● In Use
        </span>

        <span class="badge unavailable">
            ● Unavailable
        </span>

        <span class="badge maintenance">
            ● Maintenance
        </span>

    </div>

    <!-- MACHINE SECTIONS -->

    <?php foreach (['washer', 'dryer'] as $type): ?>

    <div class="section-title">

        <h2>
            <?= $type === 'washer'
                ? '🧺 Washing Machines'
                : '♨️ Dryers' ?>
        </h2>

        <p>
            Schedule for
            <?= date(
                'd F Y',
                strtotime($selectedDate)
            ) ?>
        </p>

    </div>

    <div class="machine-grid">

        <?php foreach ($machines as $machine): ?>

        <?php
        if ($machine['machine_type'] !== $type) {
            continue;
        }

        $status = $machine['display_status'];
        ?>

        <div class="machine-card">

            <!-- MACHINE ICON -->

            <div class="machine-icon">

                <svg viewBox="0 0 64 64"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="2.5">

                    <rect x="8" y="4"
                          width="48" height="56"
                          rx="6"/>

                    <path d="M8 17H56"/>

                    <circle cx="32" cy="37" r="15"/>

                    <circle cx="32" cy="37" r="11"/>

                    <circle cx="16" cy="11" r="2"/>

                    <path d="M23 11H34"/>

                    <?php if ($type === 'washer'): ?>

                    <path d="M22 38Q27 32 32 38
                             T42 38"/>

                    <?php else: ?>

                    <path d="M26 30Q22 35 26 40
                             T26 46"/>

                    <path d="M34 28Q30 33 34 38
                             T34 44"/>

                    <?php endif; ?>

                </svg>

            </div>

            <h3>
                <?= escape($machine['machine_name']) ?>
            </h3>

            <span class="badge <?= escape($status) ?>">

                <?= escape(
                    $statusLabels[$status] ?? $status
                ) ?>

            </span>

            <div class="machine-info">

                <?php if ($status === 'in-use'): ?>

                    Scheduled to be in use.<br>

                    Available after

                    <strong>
                        <?= date(
                            'h:i A',
                            strtotime(
                                $machine['current_booking']['end']
                            )
                        ) ?>
                    </strong>

                    if no following reservation.

                <?php elseif ($status === 'reserved'): ?>

                    Next reservation:<br>

                    <strong>
                        <?= date(
                            'h:i A',
                            strtotime(
                                $machine['next_booking']['start']
                            )
                        ) ?>

                        –

                        <?= date(
                            'h:i A',
                            strtotime(
                                $machine['next_booking']['end']
                            )
                        ) ?>
                    </strong>

                <?php elseif ($status === 'maintenance'): ?>

                    Machine under maintenance.

                <?php elseif ($status === 'unavailable'): ?>

                    Temporarily unavailable.

                <?php else: ?>

                    No remaining reservations
                    for the selected date.

                <?php endif; ?>

            </div>

            <!-- BOOKING SCHEDULE -->

            <div class="schedule">

                <h4>📅 Booking Schedule</h4>

                <?php if (empty($machine['schedule'])): ?>

                    <p class="no-booking">
                        No reservations.
                    </p>

                <?php else: ?>

                    <?php foreach (
                        $machine['schedule'] as $booking
                    ): ?>

                    <div class="schedule-item
                        <?= $booking['status'] === 'completed'
                            ? 'completed' : '' ?>">

                        <?= date(
                            'h:i A',
                            strtotime($booking['start'])
                        ) ?>

                        –

                        <?= date(
                            'h:i A',
                            strtotime($booking['end'])
                        ) ?>

                        <br>

                        <?= $booking['status'] === 'completed'
                            ? 'Completed'
                            : 'Reserved' ?>

                    </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <button type="button"
                    class="select-machine"
                    onclick="selectMachine(
                        <?= (int) $machine['id'] ?>
                    )"

                    <?= $machine['status'] !== 'available'
                        ? 'disabled' : '' ?>>

                <?= $machine['status'] === 'available'
                    ? 'Select Machine →'
                    : 'Not Available' ?>

            </button>

        </div>

        <?php endforeach; ?>

    </div>

    <?php endforeach; ?>

    <!-- BOOKING FORM -->

    <div class="booking-box" id="bookingForm">

        <h2>Reserve Your Laundry Slot</h2>

        <p class="description">
            Choose your machine, duration and available
            time slot to complete your booking.
        </p>

        <form method="POST" id="reservationForm">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= escape($token) ?>">

            <div class="form-group">

                <label for="machine_id">
                    Select Machine
                </label>

                <select name="machine_id"
                        id="machine_id"
                        required>

                    <option value="">
                        -- Select Machine --
                    </option>

                    <?php foreach ($machines as $machine): ?>

                    <option
                        value="<?= (int) $machine['id'] ?>"

                        <?= $machine['status'] !== 'available'
                            ? 'disabled' : '' ?>>

                        <?= escape($machine['machine_name']) ?>

                        <?= $machine['status'] !== 'available'
                            ? ' - ' . escape(
                                ucfirst($machine['status'])
                            )
                            : '' ?>

                    </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="form-row">

                <div class="form-group">

                    <label>Booking Date</label>

                    <input type="date"
                           name="booking_date"
                           id="booking_date"
                           value="<?= escape($selectedDate) ?>"
                           readonly
                           required>

                </div>

                <div class="form-group">

                    <label for="duration">
                        Duration
                    </label>

                    <select name="duration"
                            id="duration"
                            required>

                        <option value="30">
                            30 Minutes
                        </option>

                        <option value="60">
                            60 Minutes
                        </option>

                        <option value="90">
                            90 Minutes
                        </option>

                    </select>

                </div>

            </div>

            <!-- TIME SLOT SELECTION -->

            <div class="form-group">

                <label>Select Available Time Slot</label>

                <p class="slot-note">

                    🟢 Available &nbsp;
                    🔴 Reserved &nbsp;
                    ⚪ Unavailable &nbsp;
                    🔵 Selected

                </p>

                <input type="hidden"
                       name="start_time"
                       id="start_time">

                <div id="timeSlots" class="time-slots">

                    <p class="slot-note">
                        Please select a machine first.
                    </p>

                </div>

            </div>

            <!-- BOOKING SUMMARY -->

            <div class="summary">

                <h3>📋 Booking Summary</h3>

                <div class="summary-row">
                    <span>Machine</span>
                    <strong id="summaryMachine">-</strong>
                </div>

                <div class="summary-row">
                    <span>Booking Date</span>
                    <strong id="summaryDate">
                        <?= date(
                            'd M Y',
                            strtotime($selectedDate)
                        ) ?>
                    </strong>
                </div>

                <div class="summary-row">
                    <span>Start Time</span>
                    <strong id="summaryStart">-</strong>
                </div>

                <div class="summary-row">
                    <span>Estimated Completion</span>
                    <strong id="summaryEnd">-</strong>
                </div>

                <div class="summary-row">
                    <span>Duration</span>
                    <strong id="summaryDuration">
                        30 Minutes
                    </strong>
                </div>

            </div>

            <button type="submit"
                    class="confirm-btn"
                    id="confirmBtn"
                    disabled>

                ✓ Confirm Booking

            </button>

            <div class="notice">

                <strong>🌱 Sustainable Laundry Reminder</strong>

                <br>

                Wash full loads whenever possible and
                collect your laundry on time to reduce
                unnecessary resource consumption.

            </div>

        </form>

    </div>

    <div class="footer">

        © 2027 WASHWISE AI | Smart Laundry Management
        | Supporting SDG 12

    </div>

</div>

<script>

/* =========================================
   MACHINE AND BOOKING DATA
========================================= */

const machineData = <?= json_encode(
    $machineData,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
) ?>;

const selectedDate = <?= json_encode($selectedDate) ?>;

const machineSelect =
    document.getElementById('machine_id');

const durationSelect =
    document.getElementById('duration');

const startInput =
    document.getElementById('start_time');

const timeSlots =
    document.getElementById('timeSlots');

const confirmBtn =
    document.getElementById('confirmBtn');

let selectedSlot = '';

/* MALAYSIA TIME */

function malaysiaDate(value) {

    return new Date(
        value.replace(' ', 'T') + '+08:00'
    );

}

function formatTime(date) {

    return date.toLocaleTimeString('en-MY', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
        timeZone: 'Asia/Kuala_Lumpur'
    });

}

/* SELECT MACHINE FROM CARD */

function selectMachine(id) {

    machineSelect.value = id;

    generateTimeSlots();

    document.getElementById('bookingForm')
        .scrollIntoView({
            behavior: 'smooth'
        });

}

/* GENERATE AVAILABLE TIME SLOTS */

function generateTimeSlots() {

    const machineId = machineSelect.value;

    const duration = Number(durationSelect.value);

    selectedSlot = '';

    startInput.value = '';

    confirmBtn.disabled = true;

    timeSlots.innerHTML = '';

    updateSummary();

    if (!machineId || !machineData[machineId]) {

        timeSlots.innerHTML =
            '<p class="slot-note">'
            + 'Please select a machine first.'
            + '</p>';

        return;
    }

    const machine = machineData[machineId];

    if (machine.status !== 'available') {

        timeSlots.textContent =
            'This machine is unavailable.';

        return;
    }

    const currentTime = new Date();

    const midnight = malaysiaDate(
        selectedDate + ' 00:00:00'
    );

    const dayEnd = new Date(
        midnight.getTime() + 24 * 60 * 60 * 1000
    );

    let availableCount = 0;

    for (let hour = 0; hour < 24; hour++) {

        for (let minute of [0, 30]) {

            const hh = String(hour).padStart(2, '0');

            const mm = String(minute).padStart(2, '0');

            const timeValue = hh + ':' + mm;

            const slotStart = malaysiaDate(
                selectedDate + ' ' + timeValue + ':00'
            );

            const slotEnd = new Date(
                slotStart.getTime()
                + duration * 60 * 1000
            );

            const isPast =
                slotStart <= currentTime;

            const exceedsDay =
                slotEnd > dayEnd;

            const isBooked = machine.bookings.some(
                booking => {

                    const bookingStart =
                        malaysiaDate(booking.start);

                    const bookingEnd =
                        malaysiaDate(booking.end);

                    return slotStart < bookingEnd
                        && slotEnd > bookingStart;
                }
            );

            const button =
                document.createElement('button');

            button.type = 'button';

            button.className = 'time-slot';

            button.textContent = formatTime(slotStart);

            if (isPast || exceedsDay) {

                button.disabled = true;

                button.title =
                    'This time slot is unavailable';

            } else if (isBooked) {

                button.disabled = true;

                button.classList.add('booked');

                button.title =
                    'This time slot is already reserved';

            } else {

                availableCount++;

                button.addEventListener(
                    'click',
                    function () {

                        document.querySelectorAll(
                            '.time-slot'
                        ).forEach(slot => {
                            slot.classList.remove(
                                'selected'
                            );
                        });

                        button.classList.add('selected');

                        selectedSlot = timeValue;

                        startInput.value = timeValue;

                        confirmBtn.disabled = false;

                        updateSummary();

                    }
                );

            }

            timeSlots.appendChild(button);

        }

    }

    if (availableCount === 0) {

        const message = document.createElement('p');

        message.className = 'slot-note';

        message.textContent =
            'No available slots. Please select '
            + 'another machine or date.';

        timeSlots.prepend(message);

    }

}

/* UPDATE BOOKING SUMMARY */

function updateSummary() {

    const machineId = machineSelect.value;

    const duration = Number(durationSelect.value);

    document.getElementById(
        'summaryMachine'
    ).textContent = machineId && machineData[machineId]
        ? machineData[machineId].name
        : '-';

    document.getElementById(
        'summaryDuration'
    ).textContent = duration + ' Minutes';

    if (!selectedSlot) {

        document.getElementById(
            'summaryStart'
        ).textContent = '-';

        document.getElementById(
            'summaryEnd'
        ).textContent = '-';

        return;

    }

    const start = malaysiaDate(
        selectedDate + ' ' + selectedSlot + ':00'
    );

    const end = new Date(
        start.getTime() + duration * 60 * 1000
    );

    document.getElementById(
        'summaryStart'
    ).textContent = formatTime(start);

    document.getElementById(
        'summaryEnd'
    ).textContent = formatTime(end);

}

machineSelect.addEventListener(
    'change',
    generateTimeSlots
);

durationSelect.addEventListener(
    'change',
    generateTimeSlots
);

/* =========================================
   BOOKING CONFIRMATION POPUP
========================================= */

const reservationForm =
    document.getElementById('reservationForm');

let confirmed = false;

reservationForm.addEventListener(
    'submit',
    function(event) {

        if (confirmed) {
            return;
        }

        event.preventDefault();

        if (!machineSelect.value || !selectedSlot) {

            alert('Please select a machine and time slot.');

            return;

        }

        const machine =
            document.getElementById(
                'summaryMachine'
            ).textContent;

        const start =
            document.getElementById(
                'summaryStart'
            ).textContent;

        const end =
            document.getElementById(
                'summaryEnd'
            ).textContent;

        const duration =
            document.getElementById(
                'summaryDuration'
            ).textContent;

        const details =
            'Machine: ' + machine + '\n'
            + 'Date: ' + selectedDate + '\n'
            + 'Time: ' + start + ' - ' + end + '\n'
            + 'Duration: ' + duration;

        if (typeof Swal === 'undefined') {

            if (confirm('Confirm your booking?\n\n' + details)) {

                confirmed = true;

                reservationForm.requestSubmit();

            }

            return;

        }

        Swal.fire({

            title: 'Confirm Your Booking?',

            text: details,

            icon: 'question',

            showCancelButton: true,

            confirmButtonColor: '#087db5',

            cancelButtonColor: '#94a3b8',

            confirmButtonText: 'Yes, Confirm Booking',

            cancelButtonText: 'Cancel',

            customClass: {
                htmlContainer: 'booking-popup-text'
            }

        }).then(result => {

            if (result.isConfirmed) {

                confirmed = true;

                reservationForm.requestSubmit();

            }

        });

    }
);

/* =========================================
   SUCCESS AND ERROR NOTIFICATIONS
========================================= */

const popup = <?= json_encode(
    $popup,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
) ?>;

if (popup) {

    if (popup.type === 'success') {

        const details =
            'Your laundry slot has been reserved.\n\n'
            + 'Machine: ' + popup.machine + '\n'
            + 'Date: ' + popup.date + '\n'
            + 'Time: ' + popup.start
            + ' - ' + popup.end + '\n'
            + 'Duration: ' + popup.duration
            + ' Minutes';

        if (typeof Swal !== 'undefined') {

            Swal.fire({

                icon: 'success',

                title: 'Booking Confirmed!',

                text: details,

                confirmButtonText: 'Done',

                confirmButtonColor: '#087db5'

            });

        } else {

            alert('Booking Confirmed!\n\n' + details);

        }

    } else {

        if (typeof Swal !== 'undefined') {

            Swal.fire({

                icon: 'warning',

                title: popup.title,

                text: popup.message,

                confirmButtonText: 'Choose Another Slot',

                confirmButtonColor: '#087db5'

            });

        } else {

            alert(popup.message);

        }

    }

}

</script>

<style>

.swal2-html-container {
    white-space: pre-line;
    line-height: 1.9 !important;
    font-size: 15px !important;
}

.swal2-popup {
    border-radius: 20px !important;
}

</style>

</body>
</html>