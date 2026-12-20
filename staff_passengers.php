<?php
session_start();
require_once "db.php";

// Allow only Station Staff
if (
    !isset($_SESSION["staff_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "Station Staff"
) {
    header("Location: signin.php");
    exit();
}

// Get bookings and their passenger details
$sql = "
    SELECT
        b.id AS booking_id,
        b.destination,
        b.travel_date,
        b.vehicle,
        b.booking_status,
        bp.passenger_name,
        bp.passenger_phone,
        bp.passenger_email,
        bp.seat_number
    FROM bookings b
    INNER JOIN booking_passengers bp
        ON b.id = bp.booking_id
    ORDER BY b.travel_date DESC, b.id DESC, bp.seat_number ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Unable to load passenger records: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Lists | Injibara Transport</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            background: #f8f5f1;
            font-family: Arial, sans-serif;
            color: #3b2920;
        }

        .container {
            max-width: 1150px;
            margin: auto;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        h1 {
            margin: 0 0 8px;
            color: #4b2e20;
        }

        .subtitle {
            color: #806d61;
        }

        .back {
            background: #5b3827;
            color: white;
            padding: 11px 18px;
            text-decoration: none;
            border-radius: 7px;
        }

        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            overflow-x: auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #eee5df;
            font-size: 14px;
        }

        th {
            background: #f5eee8;
            color: #5b3827;
        }

        tr:hover {
            background: #fdfaf7;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            background: #fff0d9;
            color: #9a641d;
            font-size: 12px;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #806d61;
        }

        @media (max-width: 600px) {
            body {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="top">
        <div>
            <h1>Passenger Lists</h1>
            <div class="subtitle">
                View passengers and their booking information.
            </div>
        </div>

        <a href="staff_dashboard.php" class="back">
            Back to Dashboard
        </a>
    </div>

    <div class="table-container">

        <?php if ($result->num_rows > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Passenger Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Destination</th>
                        <th>Travel Date</th>
                        <th>Vehicle</th>
                        <th>Seat</th>
                        <th>Booking Status</th>
                    </tr>
                </thead>
 <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= htmlspecialchars($row["booking_id"]) ?></td>

                            <td>
                                <?= htmlspecialchars($row["passenger_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["passenger_phone"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["passenger_email"] ?? "") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["destination"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["travel_date"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["vehicle"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["seat_number"]) ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars($row["booking_status"]) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

        <?php else: ?>

            <div class="empty">
                No passenger records found.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>