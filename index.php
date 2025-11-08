<?php
include 'db_connect.php';

$message = "";

// *** PRG Pattern-এর জন্য সংশোধন: GET রিকোয়েস্ট থেকে মেসেজ হ্যান্ডেল করা ***
if (isset($_GET['status']) && isset($_GET['msg'])) {
    // URL থেকে মেসেজ ডিকোড করে দেখানো
    $message = urldecode($_GET['msg']);
}
// *** সংশোধন শেষ ***

// আজকের দিনের নাম (সংক্ষিপ্ত, যেমন: Mon, Tue)
$today_day = date('D'); 

// --- বুকিং লজিক ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['book_appointment'])) {
    $doctor_id = $conn->real_escape_string($_POST['doctor_id']);
    $patient_name = $conn->real_escape_string($_POST['patient_name']);
    $patient_phone = $conn->real_escape_string($_POST['patient_phone']);

    // ক্যাপাসিটি এবং উপলব্ধতা চেক করার জন্য কোয়েরি
    $sql_check_capacity = "SELECT d.seat_capacity, d.available_days, COUNT(a.id) AS booked_count
                           FROM doctors d 
                           LEFT JOIN appointments a ON d.id = a.doctor_id AND DATE(a.booked_at) = CURDATE()
                           WHERE d.id = '$doctor_id' 
                           GROUP BY d.id";
    $result_capacity = $conn->query($sql_check_capacity);
    $capacity_data = $result_capacity->fetch_assoc(); 

    if (!$capacity_data || $capacity_data['seat_capacity'] === null) {
        $message = "❌ Error: Doctor data could not be retrieved.";
    } else {
        $is_available_today_check = (strpos($capacity_data['available_days'], $today_day) !== false);

        if (!$is_available_today_check) {
            $message = "⚠️ Sorry, this doctor is not available today (" . $today_day . ").";
        } elseif ($capacity_data['booked_count'] < $capacity_data['seat_capacity']) {
            // বুকিং ইনসার্ট লজিক
            $sql_insert = "INSERT INTO appointments (doctor_id, patient_name, patient_phone) 
                           VALUES ('$doctor_id', '$patient_name', '$patient_phone')";

            if ($conn->query($sql_insert) === TRUE) {
                // *** PRG Pattern-এর মূল সংশোধন: সফল হলে রিডাইরেক্ট করুন ***
                $success_msg = urlencode("✅ Appointment booked successfully! We will contact you soon.");
                header("Location: index.php?status=success&msg=" . $success_msg);
                exit(); // রিডাইরেক্ট করার পর কোড এক্সিকিউশন বন্ধ করা আবশ্যক
                
            } else {
                $message = "❌ Error booking appointment: " . $conn->error;
            }
        } else {
            $message = "⚠️ Sorry, this doctor is fully booked for today. Please try again tomorrow.";
        }
    }
}

// ডাক্তারদের তথ্য ও আজকের বুকিং সংখ্যা নিয়ে আসা
$sql_doctors = "SELECT d.*, COUNT(a.id) AS booked_count
                FROM doctors d
                LEFT JOIN appointments a ON d.id = a.doctor_id AND DATE(a.booked_at) = CURDATE()
                GROUP BY d.id";

$result_doctors = $conn->query($sql_doctors);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NatureCare Clinic - Book Your Appointment</title>
    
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
            --light-red: #ffe0e0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: var(--warm-white);
            color: var(--text-light);
            line-height: 1.6;
        }

        .container { max-width: 1200px; margin: auto; padding: 20px; }
        h1 { font-family: 'Merriweather', serif; color: var(--text-dark); text-align: center; margin-bottom: 40px; font-size: 2.5em; position: relative; }
        h1::after { content: ''; position: absolute; bottom: -10px; left: 50%; transform: translateX(-50%); width: 80px; height: 3px; background-color: var(--primary-green); border-radius: 5px; }

        .message { padding: 12px 20px; border-radius: 8px; text-align: center; margin-bottom: 30px; font-weight: 600; animation: fadeIn 0.5s ease-out; background-color: var(--light-green); color: var(--secondary-green); }
        .message[style*="❌"] { background-color: var(--light-red); color: var(--red-alert); }
        .message[style*="⚠️"] { background-color: #fff3cd; color: #856404; }

        .doctor-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px; justify-content: center; }

        .card {
            background: white; border: 1px solid var(--border-color); padding: 25px; border-radius: 12px; box-shadow: 0 8px 20px var(--shadow-color); text-align: center; transition: transform 0.3s ease, box-shadow 0.3s ease; opacity: 0; animation: fadeIn 0.8s ease-out forwards; animation-delay: var(--delay); position: relative; overflow: hidden;
        }
        .card:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }

        .profile-photo {
            width: 120px; height: 120px; overflow: hidden; border-radius: 50%; margin: 0 auto 18px; border: 4px solid var(--primary-green); box-shadow: 0 0 0 6px rgba(40, 167, 69, 0.2); transition: all 0.3s ease;
        }
        .card:hover .profile-photo { transform: scale(1.05); border-color: var(--secondary-green); }
        .profile-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }

        .card h2 { font-family: 'Merriweather', serif; color: var(--primary-green); margin-top: 10px; font-size: 1.8em; margin-bottom: 8px; }
        .card p strong { color: var(--text-dark); }
        .card hr { border: none; border-top: 1px solid var(--border-color); margin: 20px 0; }

        .booking-form { text-align: left; margin-top: 15px; }
        .booking-form label { display: block; margin-top: 12px; margin-bottom: 5px; font-weight: 600; color: var(--text-dark); }
        .booking-form input { width: calc(100% - 20px); padding: 10px; margin-bottom: 10px; border: 1px solid var(--border-color); border-radius: 6px; box-sizing: border-box; font-family: 'Poppins', sans-serif; transition: border-color 0.3s ease; }
        .booking-form input:focus { border-color: var(--primary-green); outline: none; box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.2); }
        .booking-form button { background-color: var(--primary-green); color: white; padding: 12px 20px; border: none; border-radius: 6px; cursor: pointer; width: 100%; margin-top: 15px; font-size: 1.1em; font-weight: 600; transition: background-color 0.3s ease, transform 0.2s ease; }
        .booking-form button:hover { background-color: var(--secondary-green); transform: translateY(-2px); }

        .full-booked { background-color: var(--light-red); color: var(--red-alert); padding: 10px; border-radius: 8px; font-weight: 600; margin-top: 20px; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 480px) {
            h1 { font-size: 1.8em; }
            .doctor-list { grid-template-columns: 1fr; }
            body { padding: 10px; }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>🌱 NatureCare Clinic <br> Your Health, Our Priority</h1>
    <p style="text-align: center; color: var(--text-dark); margin-bottom: 30px;">
        Today is: **<?php echo date('l, F jS, Y'); ?> (<?php echo $today_day; ?>)**
    </p>

    <?php if ($message): ?>
        <p class="message" style="color: <?php echo (strpos($message, '✅') !== false) ? 'var(--secondary-green)' : (strpos($message, '❌') !== false ? 'var(--red-alert)' : (strpos($message, '⚠️') !== false ? '#856404' : '')); ?>;">
            <?php echo $message; ?>
        </p>
    <?php endif; ?>

    <div class="doctor-list">
        <?php
        if ($result_doctors->num_rows > 0) {
            $delay_count = 0;
            $doctor_found_today = false;

            while($row = $result_doctors->fetch_assoc()) {
                $is_available_today = (strpos($row['available_days'], $today_day) !== false);
                $is_full = ($row['booked_count'] >= $row['seat_capacity']);

                if (!$is_available_today) {
                    continue; 
                }
                
                $doctor_found_today = true;
                ?>
                <div class="card" style="--delay: <?php echo $delay_count * 0.1; ?>s;">
                    <div class="profile-photo">
                        <img src="uploads/<?php echo $row["photo"]; ?>" alt="<?php echo $row["name"]; ?>">
                    </div>
                    
                    <h2>Dr. <?php echo $row["name"]; ?></h2>
                    <p><strong>Specialty:</strong> <?php echo $row["specialty"]; ?></p>
                    <p>Available Days: <?php echo $row["available_days"]; ?></p>
                    <p>Capacity: **<?php echo $row["booked_count"]; ?> / <?php echo $row["seat_capacity"]; ?>**</p>
                    
                    <hr>
                    
                    <?php if ($is_full): ?>
                        <p class="full-booked">**Booking Full for Today!**</p>
                    <?php else: ?>
                        <h3>Book Your Slot</h3>
                        <form class="booking-form" method="POST" action="">
                            <input type="hidden" name="doctor_id" value="<?php echo $row["id"]; ?>">
                            
                            <label for="p_name_<?php echo $row["id"]; ?>">Your Name:</label>
                            <input type="text" id="p_name_<?php echo $row["id"]; ?>" name="patient_name" placeholder="Full Name" required>
                            
                            <label for="p_phone_<?php echo $row["id"]; ?>">Phone Number:</label>
                            <input type="text" id="p_phone_<?php echo $row["id"]; ?>" name="patient_phone" placeholder="e.g., 01XXXXXXXXX" required>
                            
                            <button type="submit" name="book_appointment">Confirm Booking</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php
                $delay_count++;
            }
            if (!$doctor_found_today) {
                 echo "<p style='grid-column: 1 / -1; text-align: center; font-size: 1.2em; color: var(--text-dark);'>No doctors are available today (" . $today_day . "). Please check available days or try again later.</p>";
            }
        } else {
            echo "<p style='grid-column: 1 / -1; text-align: center; font-size: 1.2em; color: var(--text-dark);'>No doctors found. Please add doctors from the admin page.</p>";
        }
        ?>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>