<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require 'db.php';

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_name = trim($_POST['room_name']);
    $description = trim($_POST['description']);
    $capacity = trim($_POST['capacity']);

    if (empty($room_name) || empty($description) || empty($capacity)) {
        $error = "Please fill in all fields.";
    } elseif (!is_numeric($capacity) || (int)$capacity <= 0) {
        $error = "Capacity must be a valid number greater than 0.";
    } else {
        $capacity = (int)$capacity;

        $check_sql = "SELECT id FROM meeting_rooms WHERE room_name = ?";
        $stmt_check = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt_check, "s", $room_name);
        mysqli_stmt_execute($stmt_check);
        $check_result = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Room name already exists.";
        } else {
            $insert_sql = "INSERT INTO meeting_rooms (room_name, description, capacity) VALUES (?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt_insert, "ssi", $room_name, $description, $capacity);

            if (mysqli_stmt_execute($stmt_insert)) {
                header('Location: admin-dashboard.php');
                exit();
            } else {
                $error = "Failed to add room.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Room</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="admin-page">

    <div class="container">
        <h1>Add New Room</h1>

        <?php if (!empty($error)) { ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php } ?>

        <?php if (!empty($message)) { ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php } ?>

        <div class="booking-form-box">
            <form method="POST" class="booking-form">
                <div class="form-group">
                    <label for="room_name">Room Name</label>
                    <input type="text" name="room_name" id="room_name" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <input type="text" name="description" id="description" required>
                </div>

                <div class="form-group">
                    <label for="capacity">Capacity</label>
                    <input type="number" name="capacity" id="capacity" min="1" required>
                </div>

                <br>
                <button type="submit" class="primary-btn">Add Room</button>
                <a href="admin-dashboard.php" class="back-link">Back to Dashboard</a>
            </form>
        </div>
    </div>

</body>
</html>