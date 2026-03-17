<?php
include "db.php";

if (isset($_GET['date'])) {
    $date = mysqli_real_escape_string($conn, $_GET['date']);
    
    // Get all active slots and their booking count for the selected date
    $query = "SELECT 
                ts.slot_time,
                ts.is_active,
                COUNT(a.id) as booking_count
              FROM time_slots ts
              LEFT JOIN appointments a 
                ON ts.slot_time = a.appointment_time 
                AND a.appointment_date = '$date'
              WHERE ts.is_active = 1
              GROUP BY ts.id, ts.slot_time
              ORDER BY ts.id";
    
    $result = mysqli_query($conn, $query);
    
    $slots = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $available = 5 - $row['booking_count']; // Assuming max 5 per slot
        $slots[] = [
            'time' => $row['slot_time'],
            'available' => max(0, $available),
            'booked' => $row['booking_count']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($slots);
}
?>