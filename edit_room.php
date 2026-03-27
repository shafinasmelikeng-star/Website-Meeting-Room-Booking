<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

require 'db.php';

$error = "";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin-dashboard.php');
    exit();
}

$room_id = (int)$_GET['id'];

$select_sql = "SELECT * FROM meeting_rooms WHERE id = ?";
$stmt_select = mysqli_prepare($conn, $select_sql);
mysqli_stmt_bind_param($stmt_select, "i", $room_id);
mysqli_stmt_execute($stmt_select);
$result = mysqli_stmt_get_result($stmt_select);
$room = mysqli_fetch_assoc($result);

if (!$room) {
    header('Location: admin-dashboard.php');
    exit();
}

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

        $check_sql = "SELECT id FROM meeting_rooms WHERE room_name = ? AND id != ?";
        $stmt_check = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt_check, "si", $room_name, $room_id);
        mysqli_stmt_execute($stmt_check);
        $check_result = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Another room with the same name already exists.";
        } else {
            $update_sql = "UPDATE meeting_rooms SET room_name = ?, description = ?, capacity = ? WHERE id = ?";
            $stmt_update = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt_update, "ssii", $room_name, $description, $capacity, $room_id);

            if (mysqli_stmt_execute($stmt_update)) {
                header('Location: admin-dashboard.php');
                exit();
            } else {
                $error = "Failed to update room.";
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
    <title>Edit Room</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="admin-page">

    <div class="container">
        <h1>Edit Room</h1>

        <?php if (!empty($error)) { ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php } ?>

        <div class="booking-form-box">
            <form method="POST" class="booking-form">
                <div class="form-group">
                    <label for="room_name">Room Name</label>
                    <input type="text" name="room_name" id="room_name" value="<?php echo htmlspecialchars($room['room_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="description">Description</label>
                    <input type="text" name="description" id="description" value="<?php echo htmlspecialchars($room['description']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="capacity">Capacity</label>
                    <input type="number" name="capacity" id="capacity" min="1" value="<?php echo htmlspecialchars($room['capacity']); ?>" required>
                </div>

                <br>
                <button type="submit" class="primary-btn">Update Room</button>
                <a href="admin-dashboard.php" class="back-link">Back to Dashboard</a>
            </form>
        </div>
    </div>

</body>
</html>