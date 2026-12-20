<?php
session_start();
require_once "db.php";

if (
    !isset($_SESSION["staff_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "Station Staff"
) {
    header("Location: signin.php");
    exit();
}

$message = "";

// Update departure status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $schedule_id = (int)($_POST["schedule_id"] ?? 0);
    $status = $_POST["schedule_status"] ?? "";

    $allowed_statuses = [
        "Scheduled",
        "Departed",
        "Completed",
        "Cancelled"
    ];

    if ($schedule_id > 0 && in_array($status, $allowed_statuses, true)) {
        $stmt = $conn->prepare(
            "UPDATE schedules
             SET schedule_status = ?
             WHERE id = ?"
        );

        $stmt->bind_param("si", $status, $schedule_id);

        if ($stmt->execute()) {
            $message = "Departure status updated successfully.";
        } else {
            $message = "Could not update departure status.";
        }

        $stmt->close();
    }
}

// Get schedules created by Admin
$sql = "
    SELECT
        s.id,
        r.destination,
        v.vehicle_name,
        s.travel_date,
        s.departure_time,
        s.schedule_status
    FROM schedules s
    JOIN routes r ON s.route_id = r.id
    JOIN vehicles v ON s.vehicle_id = v.id
    ORDER BY s.travel_date ASC, s.departure_time ASC
";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Departures</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f3ed;
            margin: 0;
            padding: 30px;
            color: #3e2723;
        }

        .container {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 12px;
        }

        h2 {
            color: #5d4037;
        }

        .message {
            background: #e8f5e9;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #5d4037;
            color: white;
        }

        select, button {
            padding: 8px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        button {
            background: #a65e2e;
            color: white;
            border: none;
            cursor: pointer;
        }

        button:hover {
            background: #81451f;
        }

        .empty {
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>Manage Departures</h2>
    <p>View scheduled trips and update their departure status.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($result && $result->num_rows > 0): ?>

        <table>
            <tr>
                <th>Destination</th>
                <th>Vehicle</th>
                <th>Travel Date</th>
                <th>Departure Time</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
<td><?php echo htmlspecialchars($row["destination"]); ?></td>
 <td><?php echo htmlspecialchars($row["vehicle_name"]); ?></td>
<td><?php echo htmlspecialchars($row["travel_date"]); ?></td>
 <td><?php echo htmlspecialchars($row["departure_time"]); ?></td>
 <td><?php echo htmlspecialchars($row["schedule_status"]); ?></td>
                    <td>
                        <form method="POST">
                            <input
                                type="hidden"
                                name="schedule_id"
                                value="<?php echo (int)$row["id"]; ?>"
                            >

                            <select name="schedule_status">
                                <option value="Scheduled">Scheduled</option>
                                <option value="Departed">Departed</option>
                                <option value="Completed">Completed</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>

                            <button type="submit">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>

        </table>

    <?php else: ?>
        <div class="empty">
            No schedules have been added by the Administrator yet.
        </div>
    <?php endif; ?>

</div>

</body>
</html>