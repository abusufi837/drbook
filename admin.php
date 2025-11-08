<?php
include 'db_connect.php';

$message = "";

// --- GET রিকোয়েস্ট থেকে মেসেজ হ্যান্ডেল করা (PRG Pattern-এর জন্য) ---
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $message = urldecode($_GET['msg']);
}
// --- GET রিকোয়েস্ট থেকে মেসেজ হ্যান্ডেল করা শেষ ---


// --- ডিলিট এবং আপলোড লজিক ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // ১. ডাক্তার ডিলিট লজিক
    if (isset($_POST['delete_doctor'])) {
        $doctor_id_to_delete = (int)$_POST['doctor_id_to_delete'];
        
        // প্রথমে বুকিং ডিলিট (যদি ON DELETE CASCADE ডেটাবেস স্ট্রাকচারে কাজ না করে)
        $sql_delete_appointments = "DELETE FROM appointments WHERE doctor_id = '$doctor_id_to_delete'";
        $conn->query($sql_delete_appointments);
        
        // এরপর ডাক্তারকে ডিলিট করা
        $sql_delete_doctor = "DELETE FROM doctors WHERE id = '$doctor_id_to_delete'";
        
        if ($conn->query($sql_delete_doctor) === TRUE) {
            $delete_msg = urlencode("✅ Doctor successfully deleted.");
            header("Location: admin.php?status=success&msg=" . $delete_msg);
            exit();
        } else {
            $message = "❌ Error deleting doctor: " . $conn->error;
        }
    }

    // ২. অ্যাপয়েন্টমেন্ট ডিলিট লজিক
    elseif (isset($_POST['delete_appointment'])) {
        $appointment_id_to_delete = (int)$_POST['appointment_id_to_delete'];
        
        $sql_delete_appointment = "DELETE FROM appointments WHERE id = '$appointment_id_to_delete'";
        
        if ($conn->query($sql_delete_appointment) === TRUE) {
            $delete_msg = urlencode("✅ Appointment successfully deleted.");
            header("Location: admin.php?status=success&msg=" . $delete_msg);
            exit();
        } else {
            $message = "❌ Error deleting appointment: " . $conn->error;
        }
    }
    
    // ৩. ডাক্তার আপলোড লজিক (PRG Pattern যুক্ত করা হয়েছে)
    elseif (isset($_POST['add_doctor'])) {
        $name = $conn->real_escape_string($_POST['name']);
        $specialty = $conn->real_escape_string($_POST['specialty']);
        $seat_capacity = (int)$_POST['seat_capacity'];
        $available_days = $conn->real_escape_string($_POST['available_days']); 
        
        $target_dir = "uploads/";
        $photo = basename($_FILES["photo"]["name"]);
        $target_file = $target_dir . $photo;
        
        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_file)) {
            $sql = "INSERT INTO doctors (name, specialty, photo, seat_capacity, available_days) 
                    VALUES ('$name', '$specialty', '$photo', '$seat_capacity', '$available_days')";
            
            if ($conn->query($sql) === TRUE) {
                // ✅ সফলভাবে যোগ হওয়ার পর রিডাইরেক্ট করা
                $success_msg = urlencode("✅ Dr. " . $name . " successfully added.");
                header("Location: admin.php?status=success&msg=" . $success_msg);
                exit();
            } else {
                $message = "❌ Error inserting doctor data: " . $conn->error;
            }
        } else {
            $message = "❌ Sorry, there was an error uploading your file. Check file size/permissions.";
        }
    }
}
// --- লজিক শেষ ---

// বুকিং-এর তথ্য এবং মোট বুকিং সংখ্যা নিয়ে আসা
$sql_appointments = "SELECT a.*, d.name AS doctor_name, d.specialty, d.seat_capacity
                     FROM appointments a
                     JOIN doctors d ON a.doctor_id = d.id
                     WHERE DATE(a.booked_at) = CURDATE()
                     ORDER BY a.booked_at DESC";
$result_appointments = $conn->query($sql_appointments);

// মোট বুকিং সংখ্যা (আজকের)
$sql_total_bookings_per_doctor = "SELECT doctor_id, COUNT(id) AS total_bookings_today 
                                    FROM appointments 
                                    WHERE DATE(booked_at) = CURDATE() 
                                    GROUP BY doctor_id";
$result_total_bookings = $conn->query($sql_total_bookings_per_doctor);
$bookings_today_count = [];
while($row = $result_total_bookings->fetch_assoc()){
    $bookings_today_count[$row['doctor_id']] = $row['total_bookings_today'];
}

// সমস্ত ডাক্তারদের তালিকা
$sql_all_doctors = "SELECT * FROM doctors ORDER BY name ASC";
$result_all_doctors = $conn->query($sql_all_doctors);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NatureCare Admin Dashboard</title>
    
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-green: #28a745;
            --secondary-green: #218838;
            --light-green: #e9f5e9;
            --text-dark: #333;
            --text-light: #666;
            --border-color: #e0e0e0;
            --shadow-color: rgba(0,0,0,0.08);
            --warm-white: #fcfcfc;
            --red-alert: #dc3545;
            --light-red: #f8d7da;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--warm-white);
            color: var(--text-light);
            line-height: 1.6;
        }

        .container { max-width: 1300px; margin: auto; padding: 20px; }
        h1 { font-family: 'Merriweather', serif; color: var(--text-dark); text-align: center; margin-bottom: 40px; font-size: 2.5em; position: relative; }
        h1::after { content: ''; position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%); width: 100px; height: 3px; background-color: var(--primary-green); border-radius: 5px; }

        .message { padding: 12px 20px; border-radius: 8px; text-align: center; margin-bottom: 30px; font-weight: 600; animation: fadeIn 0.5s ease-out; background-color: var(--light-green); color: var(--secondary-green); }
        .message[style*="❌"] { background-color: var(--light-red); color: var(--red-alert); }

        .section { background: white; border: 1px solid var(--border-color); padding: 25px; border-radius: 12px; box-shadow: 0 8px 20px var(--shadow-color); margin-bottom: 40px; }
        .section h2 { font-family: 'Merriweather', serif; color: var(--primary-green); margin-top: 0; margin-bottom: 25px; font-size: 1.8em; border-bottom: 1px dashed var(--border-color); padding-bottom: 15px; }

        form label { display: block; margin-top: 15px; margin-bottom: 5px; font-weight: 600; color: var(--text-dark); }
        form input { width: calc(100% - 22px); padding: 10px; border: 1px solid var(--border-color); border-radius: 6px; box-sizing: border-box; font-family: 'Poppins', sans-serif; transition: border-color 0.3s ease; }
        form input[type="file"] { padding: 8px; }
        form input:focus { border-color: var(--primary-green); outline: none; box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.2); }
        form button { background-color: var(--primary-green); color: white; padding: 12px 25px; border: none; border-radius: 6px; cursor: pointer; margin-top: 25px; font-size: 1.1em; font-weight: 600; transition: background-color 0.3s ease, transform 0.2s ease; }
        form button:hover { background-color: var(--secondary-green); transform: translateY(-2px); }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; background-color: white; border-radius: 8px; overflow: hidden; }
        th, td { border: 1px solid var(--border-color); padding: 12px; text-align: left; font-size: 0.95em; color: var(--text-dark); }
        th { background-color: var(--light-green); font-weight: 600; color: var(--secondary-green); text-transform: uppercase; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #e6ffe6; }

        .capacity-info { font-weight: 600; color: var(--text-dark); }
        .full-label { background-color: var(--red-alert); color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.8em; margin-left: 10px; }
        .available-label { background-color: var(--primary-green); color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.8em; margin-left: 10px; }
        .doctor-profile-thumb { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; vertical-align: middle; margin-right: 10px; border: 2px solid var(--primary-green); }

        .delete-button { background-color: var(--red-alert); color: white; border: none; padding: 6px 10px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.85em; transition: background-color 0.2s ease, transform 0.1s ease; }
        .delete-button:hover { background-color: #c82333; transform: translateY(-1px); }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            table { display: block; overflow-x: auto; white-space: nowrap; }
            th, td { padding: 8px; }
            h1 { font-size: 1.8em; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🛡️ NatureCare Admin Dashboard</h1>
    <p style="text-align: center; color: var(--text-dark); margin-bottom: 30px;">
        Manage Doctors & Appointments. Today is: **<?php echo date('l, F jS, Y'); ?>**
    </p>

    <?php if ($message): ?>
        <p class="message" style="color: <?php echo (strpos($message, '✅') !== false) ? 'var(--secondary-green)' : 'var(--red-alert)'; ?>; background-color: <?php echo (strpos($message, '✅') !== false) ? 'var(--light-green)' : 'var(--light-red)'; ?>;">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>

    <div class="section">
        <h2>➕ Add New Doctor</h2>
        <form method="POST" action="" enctype="multipart/form-data">
            <label>Doctor's Name:</label>
            <input type="text" name="name" required>
            
            <label>Specialty:</label>
            <input type="text" name="specialty" required>

            <label>Seat Capacity (Max Bookings per Day):</label>
            <input type="number" name="seat_capacity" value="10" min="1" required>
            
            <label>Available Days (Comma separated, e.g., Mon,Tue,Wed):</label>
            <input type="text" name="available_days" value="Mon,Tue,Wed,Thu,Fri,Sat,Sun" required>
            
            <label>Doctor's Photo (JPG/PNG):</label>
            <input type="file" name="photo" accept="image/jpeg,image/png" required>
            
            <button type="submit" name="add_doctor">Add Doctor</button>
        </form>
    </div>

    <div class="section">
        <h2>👨‍⚕️ All Doctors List (Total: <?php echo $result_all_doctors->num_rows; ?>)</h2>
        <?php if ($result_all_doctors->num_rows > 0) { ?>
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Specialty</th>
                        <th>Capacity</th>
                        <th>Available Days</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_all_doctors->fetch_assoc()) { ?>
                        <tr>
                            <td><img src="uploads/<?php echo $row["photo"]; ?>" alt="<?php echo $row["name"]; ?>" class="doctor-profile-thumb"></td>
                            <td>**Dr. <?php echo $row["name"]; ?>**</td>
                            <td><?php echo $row["specialty"]; ?></td>
                            <td><?php echo $row["seat_capacity"]; ?></td>
                            <td><?php echo $row["available_days"]; ?></td>
                            <td>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('WARNING: Deleting Dr. <?php echo $row["name"]; ?> will delete ALL associated appointments. Are you sure?');">
                                    <input type="hidden" name="doctor_id_to_delete" value="<?php echo $row["id"]; ?>">
                                    <button type="submit" name="delete_doctor" class="delete-button">🗑️ Delete Dr.</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <p style="text-align: center;">No doctors registered yet. Please add a doctor above.</p>
        <?php } ?>
    </div>

    <div class="section">
        <h2>📅 Today's Appointments (<?php echo $result_appointments->num_rows; ?> Bookings)</h2>
        <?php if ($result_appointments->num_rows > 0) { ?>
            <table>
                <thead>
                    <tr>
                        <th>Doctor Name</th>
                        <th>Patient Name</th>
                        <th>Phone Number</th>
                        <th>Capacity</th>
                        <th>Bookings Today</th>
                        <th>Status</th>
                        <th>Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_appointments->fetch_assoc()) { 
                        $current_doctor_bookings = isset($bookings_today_count[$row['doctor_id']]) ? $bookings_today_count[$row['doctor_id']] : 0;
                        $is_full = ($current_doctor_bookings >= $row['seat_capacity']);
                    ?>
                        <tr>
                            <td>**Dr. <?php echo $row["doctor_name"]; ?>**</td>
                            <td><?php echo $row["patient_name"]; ?></td>
                            <td><?php echo $row["patient_phone"]; ?></td>
                            <td><?php echo $row["seat_capacity"]; ?></td>
                            <td>
                                <span class="capacity-info"><?php echo $current_doctor_bookings; ?></span>
                            </td>
                            <td>
                                <?php if($is_full): ?>
                                    <span class="full-label">FULL</span>
                                <?php else: ?>
                                    <span class="available-label">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('h:i A', strtotime($row["booked_at"])); ?></td>
                            <td>
                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this appointment?');">
                                    <input type="hidden" name="appointment_id_to_delete" value="<?php echo $row["id"]; ?>">
                                    <button type="submit" name="delete_appointment" class="delete-button">❌ Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } else { ?>
            <p style="text-align: center;">No appointments found for today.</p>
        <?php } ?>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>