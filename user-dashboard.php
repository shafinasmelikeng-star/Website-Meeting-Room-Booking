<?php
session_start();

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header('Location: admin-dashboard.php');
    exit();
}

require 'db.php';

$message = "";
$error = "";
$username = $_SESSION['username'];

/* Get current user ID */
$stmt_user = mysqli_prepare($conn, "SELECT id, username FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt_user, "s", $username);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

$user_id = $user['id'];

/* Handle new booking */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_room'])) {
    $room_id = (int) $_POST['room_id'];
    $booking_date = trim($_POST['booking_date']);
    $start_time = trim($_POST['start_time']);
    $end_time = trim($_POST['end_time']);

    if (empty($room_id) || empty($booking_date) || empty($start_time) || empty($end_time)) {
        $error = "Please fill in all booking fields.";
    } elseif ($start_time >= $end_time) {
        $error = "End time must be later than start time.";
    } else {
        /* Check overlapping booking */
        $conflict_sql = "
            SELECT id 
            FROM bookings 
            WHERE room_id = ?
              AND booking_date = ?
              AND status IN ('pending', 'confirmed')
              AND (
                    (? < end_time) AND (? > start_time)
                  )
        ";
        $stmt_conflict = mysqli_prepare($conn, $conflict_sql);
        mysqli_stmt_bind_param($stmt_conflict, "isss", $room_id, $booking_date, $start_time, $end_time);
        mysqli_stmt_execute($stmt_conflict);
        $conflict_result = mysqli_stmt_get_result($stmt_conflict);

        if (mysqli_num_rows($conflict_result) > 0) {
            $error = "This room is already booked for the selected time.";
        } else {
            $insert_sql = "
                INSERT INTO bookings (user_id, room_id, booking_date, start_time, end_time, status)
                VALUES (?, ?, ?, ?, ?, 'pending')
            ";
            $stmt_insert = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt_insert, "iisss", $user_id, $room_id, $booking_date, $start_time, $end_time);

            if (mysqli_stmt_execute($stmt_insert)) {
                $message = "Booking submitted successfully.";
            } else {
                $error = "Failed to submit booking.";
            }
        }
    }
}

/* Optional: allow user to cancel own booking */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $booking_id = (int) $_POST['booking_id'];

    $cancel_sql = "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?";
    $stmt_cancel = mysqli_prepare($conn, $cancel_sql);
    mysqli_stmt_bind_param($stmt_cancel, "ii", $booking_id, $user_id);

    if (mysqli_stmt_execute($stmt_cancel)) {
        $message = "Booking cancelled successfully.";
    } else {
        $error = "Failed to cancel booking.";
    }
}

/* Get all rooms */
$rooms_sql = "SELECT * FROM meeting_rooms ORDER BY room_name ASC";
$rooms_result = mysqli_query($conn, $rooms_sql);

/* For dropdown */
$rooms_dropdown_sql = "SELECT * FROM meeting_rooms ORDER BY room_name ASC";
$rooms_dropdown_result = mysqli_query($conn, $rooms_dropdown_sql);

/* Get current user's bookings */
$my_bookings_sql = "
    SELECT 
        bookings.id,
        bookings.booking_date,
        bookings.start_time,
        bookings.end_time,
        bookings.status,
        meeting_rooms.room_name
    FROM bookings
    INNER JOIN meeting_rooms ON bookings.room_id = meeting_rooms.id
    WHERE bookings.user_id = ?
    ORDER BY bookings.booking_date DESC, bookings.start_time DESC
";
$stmt_bookings = mysqli_prepare($conn, $my_bookings_sql);
mysqli_stmt_bind_param($stmt_bookings, "i", $user_id);
mysqli_stmt_execute($stmt_bookings);
$my_bookings_result = mysqli_stmt_get_result($stmt_bookings);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="user-page">

    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($user['username']); ?></h1>

        <?php if (!empty($message)) { ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php } ?>

        <?php if (!empty($error)) { ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php } ?>

        <!-- Available Rooms -->
        <section>
            <h2>Available Meeting Rooms</h2>
            <table>
                <tr>
                    <th>Room Name</th>
                    <th>Description</th>
                    <th>Capacity</th>
                </tr>

                <?php while ($room = mysqli_fetch_assoc($rooms_result)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($room['room_name']); ?></td>
                        <td><?php echo htmlspecialchars($room['description']); ?></td>
                        <td><?php echo htmlspecialchars($room['capacity']); ?></td>
                    </tr>
                <?php } ?>
            </table>
        </section>

        <!-- Booking Form -->
        <section>
            <h2>Book a Meeting Room</h2>

            <div class="booking-form-box">
                <form method="POST" class="booking-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="room_id">Select Room</label>
                            <select name="room_id" id="room_id" required>
                                <option value="">-- Choose a Room --</option>
                                <?php while ($room_option = mysqli_fetch_assoc($rooms_dropdown_result)) { ?>
                                    <option value="<?php echo $room_option['id']; ?>">
                                        <?php echo htmlspecialchars($room_option['room_name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="booking_date">Date</label>
                            <input type="date" name="booking_date" id="booking_date" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_time">Start Time</label>
                            <input type="time" name="start_time" id="start_time" required>
                        </div>

                        <div class="form-group">
                            <label for="end_time">End Time</label>
                            <input type="time" name="end_time" id="end_time" required>
                        </div>
                    </div>

                    <button type="submit" name="book_room" class="primary-btn">Submit Booking</button>
                </form>
            </div>
        </section>

        <!-- My Bookings -->
        <section>
            <h2>My Bookings</h2>
            <table>
                <tr>
                    <th>Room</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php while ($booking = mysqli_fetch_assoc($my_bookings_result)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($booking['room_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['booking_date']); ?></td>
                        <td><?php echo htmlspecialchars($booking['start_time']); ?></td>
                        <td><?php echo htmlspecialchars($booking['end_time']); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo strtolower($booking['status']); ?>">
                                <?php echo htmlspecialchars($booking['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($booking['status'] !== 'cancelled') { ?>
                                <form method="POST" class="booking-action-form">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="cancel_booking" class="cancel-btn" onclick="return confirm('Are you sure you want to cancel this booking?')">Cancel</button>
                                </form>
                            <?php } else { ?>
                                <span class="no-action-text">-</span>
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </section>

        <br>
        <a href="logout.php" class="logout-link">Logout</a>
    </div>

</body>
</html>
