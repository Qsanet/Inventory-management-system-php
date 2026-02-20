<?php
// Database connection settings
$host = "localhost";  // Change if needed
$username = "root";   // Change if using different credentials
$password = "";       // Your DB password
$database = "iot_ims"; // Replace with your actual DB name

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get form data
$Name = $_POST['cateName'];

// Prepare and bind (for security)
$stmt = $conn->prepare("INSERT INTO categories (CategoryName) VALUES (?)");
$stmt->bind_param("s", $Name);

// Execute and check
if ($stmt->execute()) {
    echo "category added successfully!";
} else {
    echo "Error: " . $stmt->error;
}

// Close connection
$stmt->close();
$conn->close();
?>
