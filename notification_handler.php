<?php
session_start();
$conn = new mysqli("localhost", "root", "", "iot_ims");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 🔔 Low stock alerts
$low_stock_sql = "SELECT ItemID, ItemName, Quantity FROM items WHERE Quantity < 3";
$result2 = $conn->query($low_stock_sql);

if ($result2 && $result2->num_rows > 0) {
    while ($row = $result2->fetch_assoc()) {
        $check_sql = "SELECT * FROM notifications 
                      WHERE type = 'low_stock' 
                      AND related_id = {$row['ItemID']} 
                      AND status = 'pending'";
        $check_result = $conn->query($check_sql);

        if ($check_result && $check_result->num_rows === 0) {
            $title = "Low Stock Alert: " . $row['ItemName'];
            $message = "Only " . $row['Quantity'] . " left in stock.";
            $insert = "INSERT INTO notifications 
                       (user_id, role, type, title, message, related_id)
                       VALUES (NULL, 'inventory_manager', 'low_stock', '$title', '$message', {$row['ItemID']})";
            $conn->query($insert);
        }
    }
}

// 📦 Item request handling
if (isset($_POST['submit_item_request'])) {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity_requested'];
    $reason = $conn->real_escape_string($_POST['reason']);
    $staff_fname = $conn->real_escape_string($_POST['firstname']);
    $staff_lname = $conn->real_escape_string($_POST['lastname']);
    $item_name = $conn->real_escape_string($_POST['itemname']);
    $user_id = (int)($_SESSION['user_id'] ?? 0);
    $depid=(int)($_SESSION['depid'] ?? 0);
    if ($quantity > 3 || $quantity < 1) {
        die("Invalid quantity requested.");
    }

    // Save request details
    $conn->query("INSERT INTO item_requests (item_id, user_id,depid, quantity, reason)
                  VALUES ($item_id, $user_id,$depid, $quantity, '$reason')");

    $request_id = $conn->insert_id;

    // Notify inventory manager
    $title = "Item Request: $item_name";
    $message = "$staff_fname $staff_lname requested $quantity of $item_name. Reason: $reason";

   $sql= $conn->query("INSERT INTO notifications 
                  (user_id, role, type, title, message, related_id)
                  VALUES ($user_id, 'inventory_manager', 'item_request', '$title', '$message', $request_id)");

   if ($sql) {
    header("Location: userpage.php?msg=item+request+sent+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}

    } else {
        echo "Error: " . $conn->error;
    }


// 🧑‍💼 Join request handling
if (isset($_POST['submit_join_request'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $user_id = (int)$_POST['user_id'];

    $title = "New Join Request";
    $message = "New user '$username' has requested to join the system.";

    $insert = "INSERT INTO notifications 
               (user_id, role, type, title, message, related_id)
               VALUES (NULL, 'admin', 'join_request', '$title', '$message', $user_id)";

    if ($conn->query($insert)) {
        echo "Join request notification sent!";
    } else {
        echo "Error: " . $conn->error;
    }
}

$conn->close();
?>
