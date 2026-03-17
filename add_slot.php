<?php
include "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['slot_time'])) {
    $slot_time = mysqli_real_escape_string($conn, $_POST['slot_time']);
    
    // Format the time
    $formatted_time = date("h:i A", strtotime($slot_time));
    
    // Check if slot already exists
    $check = "SELECT * FROM time_slots WHERE slot_time = '$formatted_time'";
    $result = mysqli_query($conn, $check);
    
    if (mysqli_num_rows($result) > 0) {
        echo "<script>
            alert('❌ This time slot already exists!');
            window.location='slots.php';
        </script>";
    } else {
        $insert = "INSERT INTO time_slots (slot_time, is_active) VALUES ('$formatted_time', 1)";
        if (mysqli_query($conn, $insert)) {
            echo "<script>
                alert('✅ New time slot added successfully!');
                window.location='slots.php';
            </script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
} else {
    header("Location: slots.php");
    exit();
}
?>