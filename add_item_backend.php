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

// Check if the form is submitted using POST method
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if unit and locationid are set
        // Get the data from the form
        $itemName = $_POST['itemName'];
        $quantity = $_POST['Quantity'];
        $unit = $_POST['un'];
        $category = $_POST['Category'];
        $supid = $_POST['supid'];
        $prp = $_POST['prp'];
        $locationid = $_POST['locid'];
        $description = $_POST['Description'];

        // Prepare the SQL query to insert data into the items table
        $stmt = $conn->prepare("INSERT INTO items (itemname, quantity, unit, category_id, supplier_id, purchase_price, locationid, description) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        // Bind parameters for the query
        $stmt->bind_param("siissdss", $itemName, $quantity, $unit, $category, $supid, $prp, $locationid, $description);

        // Execute the query
        if ($stmt->execute()) {
            echo "Item added successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }

        // Close the statement and connection
        $stmt->close();
        $conn->close();
        

}
?>
