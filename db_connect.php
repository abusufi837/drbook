<?php
// Database connection parameters for XAMPP default settings
$servername = "localhost";
$username = "root";       
$password = "";           
$dbname = "doctor_booking"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}
// If connection is successful, no output is produced.
?>