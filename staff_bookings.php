<?php
session_start();
require_once "db.php";

// Allow only Station Staff
if (
    !isset($_SESSION["staff_id"]) ||
    ($_SESSION["user_role"] ?? "") !== "Station Staff"
) {
    header("Location: signin.php");
    exit();
}

$message = "";
$error = "";

// Create CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Update booking status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $booking_id = filter_input(INPUT_POST, "booking_id", FILTER_VALIDATE_INT);
        $new_status = $_POST["booking_status"] ?? "";

        if (!$booking_id || !in_array($new_status, ["Confirmed", "Cancelled"], true)) {
            $error = "Invalid booking information.";
        } else {

            $stmt = $conn->prepare(
                "UPDATE bookings
                 SET booking_status = ?
                 WHERE id = ? AND booking_status = 'Pending'"
            );

            $stmt->bind_param("si", $new_status, $booking_id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Booking status updated successfully.";
            } else {
                $error = "Booking could not be updated. It may already have been processed.";
            }

            $stmt->close();
        }
    }
}

// Fetch all bookings
$sql = "
    SELECT
        b.id,
        b.passenger_id,
        b.vehicle,
        b.destination,
        b.travel_date,
        b.total_amount,
        b.payment_method,
        b.payment_status,
        b.booking_status,
        b.created_at,
        p.full_name AS account_name,
        p.email AS account_email
    FROM bookings b
    LEFT JOIN passengers p ON b.passenger_id = p.id
    ORDER BY b.created_at DESC
";

$bookings = $conn->query($sql);

if (!$bookings) {
    die("Unable to load bookings.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Bookings - Injibara Transport</title>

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
    gap: 15px;
    flex-wrap: wrap;
}

.logo {
    font-size: 22px;
    font-weight: bold;
}

.back-btn {
    background: #c87536;
    color: white;
    text-decoration: none;
    padding: 10px 16px;
    border-radius: 7px;
}

.container {
    width: 92%;
    max-width: 1200px;
    margin: 35px auto;
}

h1 {
    color: #4b2e24;
    margin-bottom: 10px;
}

.subtitle {
    color: #88766d;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 13px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    margin-bottom: 25px;
}

.message, .error {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.message {
    background: #e8f5e9;
    color: #27632d;
}

.error {
    background: #fdebea;
    color: #a52b25;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee5df;
    vertical-align: top;
}

th {
    background: #f8f3ed;
    color: #4b2e24;
}

td {
    color: #66564e;
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.pending {
    background: #fff2d9;
    color: #96631d;
}

.confirmed {
    background: #e4f4e6;
    color: #28733b;
}

.cancelled {
    background: #fdebea;
    color: #a52b25;
}

.payment {
    background: #f1eafa;
    color: #69459a;
}

.passenger-list {
    line-height: 1.7;
    min-width: 180px;
}
.action-form select {
    padding: 9px;
    border: 1px solid #e3d8cf;
    border-radius: 6px;
    margin-bottom: 8px;
    width: 130px;
}

.action-form button {
    display: block;
    padding: 9px 13px;
    border: none;
    background: #c87536;
    color: white;
    border-radius: 6px;
    cursor: pointer;
}

.action-form button:hover {
    background: #a65e2b;
}

.no-data {
    text-align: center;
    padding: 30px;
    color: #88766d;
}

@media(max-width:600px) {
    .container {
        width: 94%;
    }

    .card {
        padding: 16px;
    }
}
</style>
</head>

<body>

<header>
    <div class="logo">Injibara Transport</div>

    <a href="staff_dashboard.php" class="back-btn">
        Back to Dashboard
    </a>
</header>

<main class="container">

    <h1>Manage Bookings</h1>

    <p class="subtitle">
        View passenger reservations and manage their booking status.
    </p>

    <section class="card">

        <?php if ($message !== ""): ?>
            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper">

        <table>
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Account Holder</th>
                    <th>Trip Information</th>
                    <th>Passengers & Seats</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Booking Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($bookings->num_rows > 0): ?>

                <?php while ($booking = $bookings->fetch_assoc()): ?>

                    <?php
                    $booking_id = (int)$booking["id"];

                    $passenger_stmt = $conn->prepare(
                        "SELECT passenger_name, passenger_phone,
                                passenger_email, seat_number
                         FROM booking_passengers
                         WHERE booking_id = ?
                         ORDER BY seat_number ASC"
                    );

                    $passenger_stmt->bind_param("i", $booking_id);
                    $passenger_stmt->execute();

                    $passenger_details = $passenger_stmt->get_result();
                    ?>

                    <tr>

                        <td>
                            #<?php echo $booking_id; ?>
                        </td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($booking["account_name"] ?? "Unknown"); ?>
                            </strong>
                            <br>
                            <small>
                                <?php echo htmlspecialchars($booking["account_email"] ?? ""); ?>
                            </small>
                        </td>

                        <td>
                            <strong>
                                <?php echo htmlspecialchars($booking["destination"]); ?>
                            </strong>
                            <br>
                            Vehicle:
                            <?php echo htmlspecialchars($booking["vehicle"]); ?>
                            <br>
                            Date:
                            <?php echo htmlspecialchars($booking["travel_date"]); ?>
                        </td>

                        <td>
                            <div class="passenger-list">

                            <?php if ($passenger_details->num_rows > 0): ?>

                                <?php while ($passenger = $passenger_details->fetch_assoc()): ?>
    <strong>
                                        <?php echo htmlspecialchars($passenger["passenger_name"]); ?>
                                    </strong>
                                    <br>

                                    Phone:
                                    <?php echo htmlspecialchars($passenger["passenger_phone"]); ?>
                                    <br>

                                    Seat:
                                    <?php echo (int)$passenger["seat_number"]; ?>

                                    <hr>

                                <?php endwhile; ?>

                            <?php else: ?>
                                No passenger details.
                            <?php endif; ?>

                            </div>
                        </td>

                        <td>
                            <?php echo number_format((float)$booking["total_amount"], 2); ?>
                            ETB
                        </td>

                        <td>
                            <span class="status payment">
                                <?php echo htmlspecialchars($booking["payment_status"]); ?>
                            </span>
                            <br><br>
                            <?php echo htmlspecialchars($booking["payment_method"]); ?>
                        </td>

                        <td>
                            <span class="status
                            <?php
                            echo strtolower($booking["booking_status"]);
                            ?>">
                                <?php echo htmlspecialchars($booking["booking_status"]); ?>
                            </span>
                        </td>

                        <td>

                            <?php if ($booking["booking_status"] === "Pending"): ?>

                                <form method="POST" class="action-form">

                                    <input type="hidden" name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION["csrf_token"]); ?>">

                                    <input type="hidden" name="booking_id"
                                        value="<?php echo $booking_id; ?>">

                                    <select name="booking_status" required>
                                        <option value="">Choose Action</option>
                                        <option value="Confirmed">Confirm</option>
                                        <option value="Cancelled">Cancel</option>
                                    </select>

                                    <button type="submit">
                                        Update Status
                                    </button>

                                </form>

                            <?php else: ?>

                                No action available.

                            <?php endif; ?>

                        </td>

                    </tr>

                    <?php
                    $passenger_stmt->close();
                    ?>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="no-data">
                        No bookings have been made yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

        </div>

    </section>

    <p class="subtitle">
        Note: Confirm a booking only after verifying its payment.
        Updating booking status does not change payment status.
    </p>

</main>

</body>
</html>                                