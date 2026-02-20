<?php
session_start();
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
// echo "<pre>";
// print_r($_SESSION);
// echo "</pre>";

$id = (int)$_GET['id'];
$type = $_GET['type'];
$action = $_GET['action']; // approve or reject
$role = $_SESSION['role'] ?? null;

if (!$role || !in_array($action, ['approve', 'reject'])) {
    die("Unauthorized or invalid action.");
}

$status = ($action === 'approve') ? 'approved' : 'rejected';

// Fetch original notification
$notif = $conn->query("SELECT * FROM notifications WHERE id = $id")->fetch_assoc();
if (!$notif) die("Notification not found.");

$related_id = (int)$notif['related_id']; // now this is item_requests.id

$request = $conn->query("SELECT * FROM item_requests WHERE id = $related_id")->fetch_assoc();
if (!$request) die("Request not found.");

$item_id = $request['item_id'];
$user_id = $request['user_id'];
$quantity = $request['quantity'];
$reason = $request['reason'];
$depid=$request['depid'];


// ITEM REQUEST HANDLING
if ($type === 'item_request' && $role === 'inventory_manager') {
    


    if (!$item_id || !$quantity || !$reason) die("Missing session info.");

    $item = $conn->query("SELECT * FROM items WHERE ItemID = $item_id")->fetch_assoc();
    $user = $conn->query("SELECT * FROM users WHERE UserID = $user_id")->fetch_assoc();

    if (!$item || !$user) die("Item or user not found.");

    if ($status === 'approved') {
        if ($item['Quantity'] < $quantity) die("Not enough stock.");
        $conn->query("UPDATE items SET Quantity = Quantity - $quantity WHERE ItemID = $item_id");
    }

    // Insert into transactions
    $stmt = $conn->prepare("INSERT INTO transactions (ItemID, UserID, Quantity, DepartmentID, Reason, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiisss", $item_id, $user_id, $quantity, $depid, $reason, $status);
    $stmt->execute();

    // Notify requester
    $title = "Item Request $status";
   $item_name = $conn->real_escape_string($item['ItemName']);
$message = "Your request for $item_name has been $status.";
    $conn->query("INSERT INTO notifications (user_id, role, type, title, message, related_id) 
                  VALUES ($user_id, 'staff', 'item_request_feedback', '$title', '$message', $item_id)");
}
// JOIN REQUEST HANDLING
elseif ($type === 'join_request' && $role === 'admin') {
    $user_id = $related_id;

    $title = "Join Request $status";
    $message = "Your request to join the system has been $status.";
    $conn->query("INSERT INTO notifications (user_id, role, type, title, message, related_id, created_at) 
                  VALUES ($user_id, 'staff', 'join_request_feedback', '$title', '$message', $user_id, '$now')");
}

// ✅ Mark the original notification as handled
$conn->query("UPDATE notifications SET status = '$status' WHERE id = $id");

$conn->close();

// Optionally redirect back
session_start();
$_SESSION['flash_message'] = "You have successfully {$status}d the request.";

header("Location: notification_display.php");
exit();
?>
