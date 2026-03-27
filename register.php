<?php
session_start();
if (isset($_SESSION['username'])) {
    header('Location: user-dashboard.php');
    exit();
}

$error = "";
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require 'db.php';
    $username = trim($_POST['username']);
    $email = trim($_POST['email']); // Capture email
    $phone = trim($_POST['phone']); // Capture phone number
    $department = trim($_POST['department']); // Capture department
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = 'user'; // Default role for new users

    // Validation
    if (empty($username) || empty($email) || empty($phone) || empty($department) || empty($password) || empty($confirm_password)) {
        $error = "Please fill in all fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Hash the password
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        // Check if username already exists
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $stmt_check = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt_check, "s", $username);
        mysqli_stmt_execute($stmt_check);
        $check_result = mysqli_stmt_get_result($stmt_check);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username already exists.";
        } else {
            // Insert new user into the database with email, phone, and department
            $insert_sql = "INSERT INTO users (username, email, phone, department, password, role) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt_insert, "ssssss", $username, $email, $phone, $department, $password_hash, $role);

            if (mysqli_stmt_execute($stmt_insert)) {
                $message = "Registration successful! Please <a href='login.php'>Login</a>.";
                
                // Send confirmation email
                $subject = "Registration Successful";
                $message_body = "Dear $username,\n\nThank you for registering. Your account has been created successfully.\n\nBest regards,\nTeam";
                $headers = "From: no-reply@yourwebsite.com";

                if (!mail($email, $subject, $message_body, $headers)) {
                    $error = "Failed to send confirmation email.";
                }
            } else {
                $error = "Failed to register. Please try again.";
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
    <title>Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="user-page">
    <div class="container">
        <h1>Register</h1>
        <?php if (!empty($error)) { ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php } ?>
        <?php if (!empty($message)) { ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php } ?>

        <div class="booking-form-box">
            <form method="POST" class="booking-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" name="phone" id="phone" required>
                </div>

                <div class="form-group">
                    <label for="department">Department</label>
                    <input type="text" name="department" id="department" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" required>
                </div>

                <button type="submit" class="primary-btn">Register</button>
                <p>Already have an account? <a href="login.php">Login</a></p>
            </form>
        </div>
    </div>
</body>
</html>