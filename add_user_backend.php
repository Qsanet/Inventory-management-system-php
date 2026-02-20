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
$fname = $_POST['firstname'];
$uname = $_POST['username'];
$lname = $_POST['lastname'];
$phone=$_POST['phoneNo'];
$empid=$_POST['empid'];
$email = $_POST['email'];
$pwd = $_POST['password'];
$role = $_POST['role'];


// Prepare and bind (for security)
$stmt = $conn->prepare("INSERT INTO users (FirstName,LastName,Username,Email,EmployeeID,password,phone_no,UserRole) VALUES (?, ?,?,?,?,?,?,?)");
$stmt->bind_param("ssssssss", $fname,$lname,$uname,$email,$empid,$pwd,$phone,$role);

// Execute and check
if ($stmt->execute()) {
    header("Location: userpage.php?msg=User+added+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}


// Close connection
$stmt->close();
$conn->close();
?>
