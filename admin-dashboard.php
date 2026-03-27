<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}
require 'db.php';
$message = "";

// Handle booking approval/cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['action'])) {
    $booking_id = (int) $_POST['booking_id'];
    $action = $_POST['action'];
    if ($action === 'approve') {
        $new_status = 'confirmed';
    } elseif ($action === 'cancel') {
        $new_status = 'cancelled';
    } else {
        $new_status = '';
    }
    if (!empty($new_status)) {
        // Update the booking status in the database
        $stmt = mysqli_prepare($conn, "UPDATE bookings SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $booking_id);
        if (mysqli_stmt_execute($stmt)) {
            // After updating the status, send the email
            sendBookingStatusEmail($booking_id, $new_status);
            $message = "Booking status updated successfully.";
        } else {
            $message = "Failed to update booking status.";
        }
    }
}

// Function to send email
function sendBookingStatusEmail($booking_id, $booking_status) {
    require 'booking_status_update.php';  // Include the email script
    // The email will be sent using the booking_id and status passed to the function
}

// Fetch rooms and bookings
$rooms_sql = "SELECT * FROM meeting_rooms ORDER BY id DESC";
$rooms_result = mysqli_query($conn, $rooms_sql);
$bookings_sql = "SELECT bookings.id, bookings.booking_date, 
bookings.start_time, bookings.end_time, bookings.status, 
users.username AS user_name, users.department AS department,
users.phone AS phone, meeting_rooms.room_name AS
room_name FROM bookings INNER JOIN users ON
bookings.user_id = users.id INNER JOIN meeting_rooms ON
bookings.room_id = meeting_rooms.id ORDER BY
bookings.booking_date ASC, bookings.start_time ASC";
$bookings_result = mysqli_query($conn, $bookings_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="admin-page">
    <div class="container">
        <h1>Welcome, Admin</h1>
        <?php if (!empty($message)) { ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php } ?>

        <!-- Meeting Rooms Section -->
        <section>
            <h2>Meeting Rooms</h2>
            <div class="add-room-btn-container">
                <a href="add_room.php" class="add-room-btn">+ Add New Room</a>
            </div>
            <table>
                <tr>
                    <th>Room Name</th>
                    <th>Description</th>
                    <th>Capacity</th>
                    <th>Action</th>
                </tr>
                <?php while ($room = mysqli_fetch_assoc($rooms_result)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($room['room_name']); ?></td>
                        <td><?php echo htmlspecialchars($room['description']); ?></td>
                        <td><?php echo htmlspecialchars($room['capacity']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="edit_room.php?id=<?php echo $room['id']; ?>" class="btn">Edit</a>
                                <a href="delete_room.php?id=<?php echo $room['id']; ?>" class="btn delete-btn" onclick="return confirm('Are you sure you want to delete this room?')">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </section>

        <!-- Bookings Section -->
        <section>
            <h2>Bookings</h2>
            <table>
                <tr>
                    <th>User</th>
                    <th>Department</th>
                    <th>Phone</th>
                    <th>Room</th>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
                <?php while ($booking = mysqli_fetch_assoc($bookings_result)) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['department']); ?></td>
                        <td><?php echo htmlspecialchars($booking['phone']); ?></td>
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
                            <form method="POST" class="booking-action-form">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <div class="action-buttons">
                                    <button type="submit" name="action" value="approve" class="approve-btn">Approve</button>
                                    <button type="submit" name="action" value="cancel" class="cancel-btn" onclick="return confirm('Are you sure you want to cancel this booking?')">Cancel</button>
                                </div>
                            </form>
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