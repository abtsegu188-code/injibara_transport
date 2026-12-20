<?php
session_start();
require_once "db.php";

// Protect the Station Staff dashboard
if (
    !isset($_SESSION["staff_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "Station Staff"
) {
    header("Location: signin.php");
    exit();
}

$staff_name = $_SESSION["staff_name"] ?? "Station Staff";

// Dashboard statistics
$total_bookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings"
)->fetch_assoc()["total"];

$pending_bookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings WHERE booking_status = 'Pending'"
)->fetch_assoc()["total"];

$confirmed_bookings = $conn->query(
    "SELECT COUNT(*) AS total FROM bookings WHERE booking_status = 'Confirmed'"
)->fetch_assoc()["total"];

$total_passengers = $conn->query(
    "SELECT COUNT(*) AS total FROM booking_passengers"
)->fetch_assoc()["total"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Station Staff Dashboard - Injibara Transport</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f8f3ed;
    color: #403027;
}

header {
    background: #4b2e24;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 23px;
    font-weight: bold;
}

.staff-info {
    display: flex;
    align-items: center;
    gap: 18px;
}

.logout {
    background: #c87536;
    color: white;
    text-decoration: none;
    padding: 10px 17px;
    border-radius: 7px;
}

.logout:hover {
    background: #a65e2b;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: 40px auto;
}

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    color: #4b2e24;
    margin-bottom: 10px;
    font-size: 30px;
}

.welcome p {
    color: #88766d;
}

.section-title {
    color: #4b2e24;
    margin: 30px 0 18px;
    font-size: 21px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    border-left: 4px solid #c87536;
}

.stat-card p {
    color: #88766d;
    margin-bottom: 12px;
}

.stat-card h2 {
    color: #4b2e24;
    font-size: 28px;
}

.management-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 22px;
}

.management-card {
    background: white;
    padding: 28px;
    border-radius: 13px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.card-icon {
    font-size: 30px;
    margin-bottom: 15px;
}

.management-card h3 {
    color: #4b2e24;
    margin-bottom: 12px;
}

.management-card p {
    color: #88766d;
    line-height: 1.6;
    margin-bottom: 20px;
}

.card-btn {
    display: inline-block;
    background: #c87536;
    color: white;
    padding: 11px 17px;
    text-decoration: none;
    border-radius: 7px;
    font-size: 14px;
}

.card-btn:hover {
    background: #a65e2b;
}

footer {
    text-align: center;
    padding: 25px;
    color: #88766d;
    margin-top: 50px;
}

@media(max-width:600px) {
    header {
        padding: 18px 5%;
    }

    .container {
        width: 92%;
    }

    .welcome h1 {
        font-size: 25px;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">Injibara Transport</div>

    <div class="staff-info">
        <span>
            Staff: <?php echo htmlspecialchars($staff_name); ?>
        </span>

        <a href="logout.php" class="logout">Log Out</a>
    </div>
</header>

<main class="container">

    <section class="welcome">
        <h1>Station Staff Dashboard</h1>
        <p>Manage passenger bookings and transportation departures.</p>
    </section>

    <h2 class="section-title">Booking Overview</h2>

    <section class="stats">

        <div class="stat-card">
            <p>Total Bookings</p>
            <h2><?php echo $total_bookings; ?></h2>
        </div>
<div class="stat-card">
            <p>Pending Bookings</p>
            <h2><?php echo $pending_bookings; ?></h2>
        </div>

        <div class="stat-card">
            <p>Confirmed Bookings</p>
            <h2><?php echo $confirmed_bookings; ?></h2>
        </div>

        <div class="stat-card">
            <p>Booked Passengers</p>
            <h2><?php echo $total_passengers; ?></h2>
        </div>

    </section>

    <h2 class="section-title">Station Management</h2>

    <section class="management-grid">

        <div class="management-card">
            <div class="card-icon">🎫</div>
            <h3>Manage Bookings</h3>
            <p>
                View passenger reservations and check booking information.
            </p>
            <a href="staff_bookings.php" class="card-btn">
                View Bookings
            </a>
        </div>

        <div class="management-card">
            <div class="card-icon">👥</div>
            <h3>Passenger Lists</h3>
            <p>
                View passenger details and assigned seats for trips.
            </p>
            <a href="staff_passengers.php" class="card-btn">
                View Passengers
            </a>
        </div>

        <div class="management-card">
            <div class="card-icon">🚌</div>
            <h3>Manage Departures</h3>
            <p>
                Review trip information and manage departure status.
            </p>
            <a href="staff_departures.php" class="card-btn">
                Manage Departures
            </a>
        </div>

    </section>

</main>

<footer>
    © 2026 Injibara Transport. All rights reserved.
</footer>

</body>
</html>