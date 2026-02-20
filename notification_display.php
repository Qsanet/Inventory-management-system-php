<?php
session_start();
$flash_message = '';
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['role']) || !isset($_SESSION['user_id'])) {
    die("User not logged in or session expired.");
}

$role = $conn->real_escape_string($_SESSION['role']);
$user_id = (int)$_SESSION['user_id'];
$notifications = [];

if ($role === 'inventory_manager') {
    $lowStockSql = "SELECT ItemID, ItemName, Quantity FROM items WHERE Quantity < 5";
    $lowStockResult = $conn->query($lowStockSql);
    if ($lowStockResult && $lowStockResult->num_rows > 0) {
        while ($item = $lowStockResult->fetch_assoc()) {
            $notifications[] = [
                'id' => 'low_stock_' . $item['ItemID'],
                'title' => 'Low Stock Alert',
                'message' => "Item '<b>{$item['ItemName']}</b>' is low in stock. Only {$item['Quantity']} left.",
                'type' => 'low_stock',
                'created_at' => date('Y-m-d H:i:s')
            ];
        }
    }
}

if ($role === 'inventory_manager') {
    $sql = "SELECT * FROM notifications WHERE type = 'item_request' AND status = 'pending' ORDER BY created_at DESC";
} elseif ($role === 'admin') {
    $sql = "SELECT * FROM notifications WHERE type = 'join_request' AND status = 'pending' ORDER BY created_at DESC";
} elseif ($role === 'staff') {
    $sql = "SELECT * FROM notifications 
            WHERE user_id = $user_id 
              AND type IN ('item_request_feedback', 'join_request_feedback') 
              AND status = 'Pending' 
            ORDER BY created_at DESC";
} else {
    die("Unknown role.");
}

$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $notifications[] = $row;
    }
} elseif (!$result) {
    die("Query error: " . $conn->error);
}
$conn->close();

$back_link = ($role === 'staff') ? 'home.php' : 'dashboard.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: sans-serif;
            margin: 0;
            background: #f3f3f3;
        }

        .back-button {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 999;
            background: rgba(0, 0, 0, 0.4);
            color: white;
            padding: 8px 14px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 14px;
            transition: background 0.3s;
        }

        .back-button:hover {
            background: rgba(0, 0, 0, 0.7);
        }

        .container {
            max-width: 90%;
            margin: 70px auto 20px;
            background: #fff;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            font-size: 22px;
            color: #333;
        }

        .notification {
            border-left: 5px solid #007bff;
            padding: 10px 15px;
            margin-bottom: 12px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .notification.low_stock { border-left-color: #ffc107; }
        .notification.item_request { border-left-color: #6f42c1; }
        .notification.join_request { border-left-color: #e83e8c; }
        .notification.item_request_feedback { border-left-color: #28a745; }
        .notification.join_request_feedback { border-left-color: #17a2b8; }

        .notification h2 {
            font-size: 16px;
            margin: 0 0 5px;
        }

        .notification p {
            margin: 4px 0;
            font-size: 14px;
            color: #444;
        }

        .notification small {
            color: #666;
        }

        .actions {
            margin-top: 8px;
        }

        .actions a {
            display: inline-block;
            padding: 5px 10px;
            font-size: 13px;
            border-radius: 4px;
            color: white;
            text-decoration: none;
            margin-right: 5px;
        }

        .approve { background: #28a745; }
        .reject { background: #dc3545; }

        .no-notification {
            text-align: center;
            color: red;
            font-size: 16px;
            margin-top: 20px;
        }

        @media (min-width: 768px) {
            .container {
                max-width: 700px;
            }
        }
    </style>
</head>
<body>

<a href="<?= $back_link ?>" class="back-button">← Back</a>

<div class="container">
    <h1>Notifications</h1>

    <?php if (empty($notifications)): ?>
        <p class="no-notification">No notifications found for your role or session.</p>
    <?php else: ?>
        <?php if ($flash_message): ?>
            <div style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 10px; margin-bottom: 20px; border-radius: 5px;">
                <?= htmlspecialchars($flash_message) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($notifications as $note): 
            $showAction = false;
            if (
                ($note['type'] === 'item_request' && $role === 'inventory_manager') ||
                ($note['type'] === 'join_request' && $role === 'admin')
            ) {
                $showAction = true;
            }
        ?>
        <div class="notification <?= htmlspecialchars($note['type']) ?>">
            <h2><?= htmlspecialchars($note['title']) ?></h2>
            <p><?= $note['message'] ?></p>
            <small><?= isset($note['created_at']) ? $note['created_at'] : '' ?></small>

            <?php if ($showAction): ?>
                <div class="actions">
                    <a class="approve" href="action.php?id=<?= $note['id'] ?>&type=<?= $note['type'] ?>&action=approve">Approve</a>
                    <a class="reject" href="action.php?id=<?= $note['id'] ?>&type=<?= $note['type'] ?>&action=reject">Reject</a>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>
