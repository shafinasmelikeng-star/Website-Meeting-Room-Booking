<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Form</title>
</head>
<body>
    <h1>Room Booking Form</h1>
    <form action="submit_booking.php" method="POST">
        <label for="room_name">Select Room:</label>
        <select name="room_name" id="room_name" required>
            <option value="Meeting Room 1">Meeting Room 1</option>
            <option value="Board Room">Board Room</option>
            <option value="Conference Room B">Conference Room B</option>
            <option value="Conference Room A">Conference Room A</option>
        </select>

        <label for="date">Date:</label>
        <input type="date" name="date" id="date" required>

        <label for="start_time">Start Time:</label>
        <input type="time" name="start_time" id="start_time" required>

        <label for="end_time">End Time:</label>
        <input type="time" name="end_time" id="end_time" required>

        <label for="email">Your Email:</label>
        <input type="email" name="email" id="email" required>

        <button type="submit">Submit Booking</button>
    </form>
</body>
</html>