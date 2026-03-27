<?php
// Database connection file
$conn = mysqli_connect('localhost', 'root', '', 'meeting_room_booking');

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>