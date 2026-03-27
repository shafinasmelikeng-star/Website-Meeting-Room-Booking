<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';
require 'db.php';

// NOW expects variables $booking_id and $booking_status
// passed directly (not via $_POST)

$stmt = mysqli_prepare($conn, "SELECT users.email, users.username,
    bookings.booking_date, bookings.start_time, bookings.end_time,
    meeting_rooms.room_name
    FROM bookings
    INNER JOIN users ON bookings.user_id = users.id
    INNER JOIN meeting_rooms ON bookings.room_id = meeting_rooms.id
    WHERE bookings.id = ?");
mysqli_stmt_bind_param($stmt, "i", $booking_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);

if ($booking) {
    $user_email = $booking['email'];
    $room_name  = $booking['room_name'];
    $booking_date = $booking['booking_date'];
    $start_time = $booking['start_time'];
    $end_time   = $booking['end_time'];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'sandbox.smtp.mailtrap.io';
        $mail->SMTPAuth   = true;
        $mail->Username   = '75369686ea612c';
        $mail->Password   = '6c3dae75a7eb32';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 2525;

        $mail->setFrom('no-reply@yourdomain.com', 'Booking System');
        $mail->addAddress($user_email);
        $mail->isHTML(true);
        $mail->Subject = 'Booking Status Update: ' . ucfirst($booking_status);
        $mail->Body = "
            <p>Dear {$booking['username']},</p>
            <p>We would like to inform you that the status of your booking has been updated:</p>
            <p><strong>Room Name:</strong> {$room_name}</p>
            <p><strong>Booking Date:</strong> {$booking_date}</p>
            <p><strong>Start Time:</strong> {$start_time}</p>
            <p><strong>End Time:</strong> {$end_time}</p>
            <p><strong>Status:</strong> {$booking_status}</p>
            <p>Thank you for using our booking system.</p>
            <p>Best regards,<br>Your Team</p>
        ";
        $mail->send();
    } catch (Exception $e) {
        error_log("Mail error: " . $mail->ErrorInfo);
    }
}
?>