<?php
session_start();
if (isset($_SESSION['username'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header('Location: admin-dashboard.php');
        exit();
    } else {
        header('Location: user-dashboard.php');
        exit();
    }
}

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require 'db.php';
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        if ($user['role'] == 'admin') {
            header('Location: admin-dashboard.php');
            exit();
        } else {
            header('Location: user-dashboard.php');
            exit();
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Form</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <h1>Meeting Room Booking</h1>
        <h2>Login</h2>
        <?php if (!empty($error)) { ?>
            <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php } ?>
        <form action="login.php" method="POST">
            <div class="input-field">
                <input type="text" id="username" name="username" placeholder="Username" required>
            </div>
            <div class="input-field">
                <input type="password" id="password" name="password" placeholder="Password" required>
            </div>
            <div class="login-options">
                <label><input type="checkbox" id="remember-me"> Remember Me</label>
                <a href="#">Forgot Password</a>
            </div>
            <button type="submit" class="login-btn">Login</button>
            <p class="register-text">Don't have an account? <a href="register.php">Register</a></p>
        </form>
    </div>
</body>
</html>