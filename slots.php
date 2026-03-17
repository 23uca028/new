<?php
include "db.php";

// Handle slot status updates
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    if ($_POST['action'] == 'toggle_slot') {
        $slot_id = mysqli_real_escape_string($conn, $_POST['slot_id']);
        $status = mysqli_real_escape_string($conn, $_POST['status']);
        
        $update = "UPDATE time_slots SET is_active = '$status' WHERE id = '$slot_id'";
        mysqli_query($conn, $update);
        echo json_encode(['success' => true]);
        exit;
    }
}

// Fetch all slots
$slots_query = "SELECT * FROM time_slots ORDER BY slot_time";
$slots_result = mysqli_query($conn, $slots_query);

// Fetch today's bookings
$today = date('Y-m-d');
$bookings_query = "SELECT appointment_time, COUNT(*) as count FROM appointments 
                   WHERE appointment_date = '$today' 
                   GROUP BY appointment_time";
$bookings_result = mysqli_query($conn, $bookings_query);

$booked_slots = [];
while ($row = mysqli_fetch_assoc($bookings_result)) {
    $booked_slots[$row['appointment_time']] = $row['count'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Slots | House of Barber</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .slot-management {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .slot-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .slot-stats {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 10px;
            text-align: center;
            min-width: 150px;
        }
        
        .stat-card h3 {
            font-size: 14px;
            margin-bottom: 5px;
            opacity: 0.9;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: 600;
        }
        
        .slot-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .slot-item {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 5px solid #c89b3c;
        }
        
        .slot-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .slot-time {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }
        
        .slot-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .slot-bookings {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 8px;
            margin: 15px 0;
        }
        
        .slot-bookings p {
            margin: 5px 0;
            font-size: 14px;
        }
        
        .slot-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .toggle-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            flex: 1;
        }
        
        .toggle-btn.active {
            background: #dc3545;
            color: white;
        }
        
        .toggle-btn.inactive {
            background: #28a745;
            color: white;
        }
        
        .toggle-btn:hover {
            opacity: 0.9;
            transform: scale(0.98);
        }
        
        .add-slot-form {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-top: 40px;
        }
        
        .add-slot-form h3 {
            margin-bottom: 20px;
            color: #c89b3c;
        }
        
        .time-input-group {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }
        
        .time-input-group input {
            flex: 1;
            margin-bottom: 0;
        }
        
        .btn-add {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .btn-add:hover {
            background: #218838;
        }
        
        .booking-indicator {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .progress-bar {
            flex: 1;
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: #c89b3c;
            transition: width 0.3s;
        }
        
        .booking-count {
            font-size: 12px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .slot-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .slot-stats {
                justify-content: center;
            }
            
            .time-input-group {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>

<nav>
    <h1>House of Barber</h1>
    <div>
        <a href="index.html">Home</a>
        <a href="services.html">Services</a>
        <a href="about.html">About</a>
        <a href="contact.html">Contact</a>
        <a href="book.html">Book</a>
        <a href="slots.php" style="color: #c89b3c;">Manage Slots</a>
    </div>
</nav>

<section class="section">
    <div class="slot-management">
        <div class="slot-header">
            <h2>⏰ Time Slot Management</h2>
            
            <div class="slot-stats">
                <div class="stat-card">
                    <h3>Total Slots</h3>
                    <div class="number"><?php echo mysqli_num_rows($slots_result); ?></div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <h3>Today's Bookings</h3>
                    <div class="number"><?php echo array_sum($booked_slots); ?></div>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <h3>Available Today</h3>
                    <div class="number"><?php echo mysqli_num_rows($slots_result) - array_sum($booked_slots); ?></div>
                </div>
            </div>
        </div>
        
        <div class="slot-grid">
            <?php 
            mysqli_data_seek($slots_result, 0);
            while ($slot = mysqli_fetch_assoc($slots_result)): 
                $booked_count = isset($booked_slots[$slot['slot_time']]) ? $booked_slots[$slot['slot_time']] : 0;
                $max_bookings = 5; // Maximum bookings per slot
                $percentage = ($booked_count / $max_bookings) * 100;
            ?>
            <div class="slot-item" id="slot-<?php echo $slot['id']; ?>">
                <div class="slot-time"><?php echo $slot['slot_time']; ?></div>
                <div class="slot-status <?php echo $slot['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                    <?php echo $slot['is_active'] ? '● Active' : '○ Inactive'; ?>
                </div>
                
                <div class="slot-bookings">
                    <p><strong>Today's Bookings:</strong> <?php echo $booked_count; ?>/<?php echo $max_bookings; ?></p>
                    <div class="booking-indicator">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $percentage; ?>%;"></div>
                        </div>
                        <span class="booking-count"><?php echo $booked_count; ?> booked</span>
                    </div>
                </div>
                
                <div class="slot-actions">
                    <?php if ($slot['is_active']): ?>
                        <button class="toggle-btn active" onclick="toggleSlot(<?php echo $slot['id']; ?>, 0)">Deactivate</button>
                    <?php else: ?>
                        <button class="toggle-btn inactive" onclick="toggleSlot(<?php echo $slot['id']; ?>, 1)">Activate</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <!-- Add New Slot Form -->
        <div class="add-slot-form">
            <h3>➕ Add New Time Slot</h3>
            <form action="add_slot.php" method="POST" class="time-input-group">
                <input type="time" name="slot_time" step="3600" required placeholder="Select time">
                <button type="submit" class="btn-add">Add Slot</button>
            </form>
        </div>
    </div>
</section>

<footer>© 2026 House of Barber | Slot Management System</footer>

<script>
function toggleSlot(slotId, newStatus) {
    fetch('slots.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=toggle_slot&slot_id=' + slotId + '&status=' + newStatus
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update the UI
            const slotElement = document.getElementById('slot-' + slotId);
            const statusDiv = slotElement.querySelector('.slot-status');
            const button = slotElement.querySelector('.toggle-btn');
            
            if (newStatus == 1) {
                statusDiv.className = 'slot-status status-active';
                statusDiv.innerHTML = '● Active';
                button.className = 'toggle-btn active';
                button.innerHTML = 'Deactivate';
                button.setAttribute('onclick', 'toggleSlot(' + slotId + ', 0)');
            } else {
                statusDiv.className = 'slot-status status-inactive';
                statusDiv.innerHTML = '○ Inactive';
                button.className = 'toggle-btn inactive';
                button.innerHTML = 'Activate';
                button.setAttribute('onclick', 'toggleSlot(' + slotId + ', 1)');
            }
            
            // Show success message
            showNotification('Slot status updated successfully!', 'success');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating slot status', 'error');
    });
}

function showNotification(message, type) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = 'notification ' + type;
    notification.textContent = message;
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 25px;
        background: ${type === 'success' ? '#28a745' : '#dc3545'};
        color: white;
        border-radius: 5px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        z-index: 1000;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>