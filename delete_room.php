<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin-dashboard.php');
    exit();
}

$room_id = (int)$_GET['id'];

/* Check active bookings */
$check_booking_sql = "
    SELECT id 
    FROM bookings 
    WHERE room_id = ? 
      AND status IN ('pending', 'confirmed')
";
$stmt_check_booking = mysqli_prepare($conn, $check_booking_sql);
mysqli_stmt_bind_param($stmt_check_booking, "i", $room_id);
mysqli_stmt_execute($stmt_check_booking);
$booking_result = mysqli_stmt_get_result($stmt_check_booking);

if (mysqli_num_rows($booking_result) > 0) {
    echo "
    <script>
        alert('Cannot delete this room because it still has active bookings.');
        window.location.href = 'admin-dashboard.php';
    </script>
    ";
    exit();
}

/* Delete room */
$delete_sql = "DELETE FROM meeting_rooms WHERE id = ?";
$stmt_delete = mysqli_prepare($conn, $delete_sql);
mysqli_stmt_bind_param($stmt_delete, "i", $room_id);

if (mysqli_stmt_execute($stmt_delete)) {
    header('Location: admin-dashboard.php');
    exit();
} else {
    echo "
    <script>
        alert('Failed to delete room.');
        window.location.href = 'admin-dashboard.php';
    </script>
    ";
    exit();
}
?>