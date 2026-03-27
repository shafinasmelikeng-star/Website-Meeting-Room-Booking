<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['role'] != 'user') {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require 'db.php'; // Include database connection
    $user_id = $_SESSION['username']; // Assuming username is unique
    $room_id = $_POST['room_id'];
    $booking_date = $_POST['booking_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    $sql = "INSERT INTO bookings (user_id, room_id, booking_date, start_time, end_time, status) 
            VALUES ('$user_id', '$room_id', '$booking_date', '$start_time', '$end_time', 'pending')";
    
    if (mysqli_query($conn, $sql)) {
        echo "Booking request submitted!";
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Room</title>
</head>
<body>
<h1>Book a Meeting Room</h1>
<form action="book_room.php" method="POST">
    <label for="room_id">Room:</label><br>
    <select name="room_id" required>
        <?php
        // Fetch rooms from database
        $rooms_sql = "SELECT * FROM meeting_rooms";
        $rooms_result = mysqli_query($conn, $rooms_sql);
        while ($room = mysqli_fetch_assoc($rooms_result)) {
            echo "<option value='".$room['id']."'>".$room['room_name']."</option>";
        }
        ?>
    </select><br>
    <label for="booking_date">Booking Date:</label><br>
    <input type="date" id="booking_date" name="booking_date" required><br>
    <label for="start_time">Start Time:</label><br>
    <input type="time" id="start_time" name="start_time" required><br>
    <label for="end_time">End Time:</label><br>
    <input type="time" id="end_time" name="end_time" required><br>
    <button type="submit">Book Room</button>
</form>
</body>
</html>