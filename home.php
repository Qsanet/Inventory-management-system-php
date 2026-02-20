<?php
session_start();

// Check if user session data is available
// It's crucial that these session variables are set during your login process.
// If they are not set, these will default to empty strings, preventing "Undefined index" errors.
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$firstname = isset($_SESSION['firstname']) ? $_SESSION['firstname'] : '';
$lastname = isset($_SESSION['lastname']) ? $_SESSION['lastname'] : '';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$depname = isset($_SESSION['depname']) ? $_SESSION['depname'] : '';
$empid = isset($_SESSION['empid']) ? $_SESSION['empid'] : '';
$role = isset($_SESSION['role']) ? $_SESSION['role'] : '';

// Optional: Redirect to login if essential session data is missing
// In a real application, you'd uncomment this to force a login.
/*
if (empty($username) || empty($email)) {
    header('Location: login.html'); // Ensure this matches your login page path
    exit();
}
*/
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Welcome - Inventory Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: url('home.png') no-repeat center center / cover;
            color: #333;
            line-height: 1.6;
        }

        .top-header {
            background-color: #283046;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .header-left {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .header-right {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .header-right a,
        .header-right button {
            color: white;
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.3s;
        }

        .header-right a:hover,
        .header-right button:hover {
            color: #00c2ff;
        }

        .container {
            background-color: rgba(255, 255, 255, 0.85);
            margin: 2rem auto;
            padding: 1.5rem;
            border-radius: 12px;
            max-width: 95%;
            width: 100%;
        }

        h1 {
            font-size: 1.5rem;
            color: #283046;
            margin-bottom: 1rem;
            text-align: center;
        }

        p, ul {
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        ul {
            padding-left: 1.2rem;
        }

        li {
            margin-bottom: 0.5rem;
        }

        .button-container {
            text-align: center;
            margin-top: 1.5rem;
        }

        .item-link {
            background-color: #283046;
            color: #fff;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background 0.3s;
            display: inline-block;
        }

        .item-link:hover {
            background-color: #00c2ff;
        }

        .user-profile-popup {
            display: none;
            position: absolute;
            top: 60px; /* Adjust based on header height */
            right: 10px;
            background-color: #fff;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
            width: 90%;
            max-width: 300px;
            z-index: 1000;
        }

        .user-profile-popup h2 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: #283046;
            padding-bottom: 0.5rem; /* Added padding */
            border-bottom: 1px solid #eee; /* Added border */
        }

        .user-profile-popup p {
            margin: 0.25rem 0;
            font-size: 0.9rem;
            color: #000;
        }

        .user-profile-popup strong {
            color: #555;
        }

        .user-profile-popup button {
            background-color: #007bff;
            color: white;
            padding: 0.6rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 0.8rem;
            width: 100%;
            transition: background-color 0.3s;
        }

        .user-profile-popup button:hover {
            background-color: #0056b3;
        }

        /* Style for the logout button */
        .user-profile-popup button.logout-btn {
            background-color: #e74c3c; /* Red for logout */
            margin-top: 0.5rem; /* Slightly less margin than edit button */
        }

        .user-profile-popup button.logout-btn:hover {
            background-color: #c0392b;
        }

        @media (min-width: 600px) {
            h1 {
                font-size: 2rem;
            }

            .container {
                padding: 2rem;
                max-width: 800px;
            }

            .user-profile-popup {
                width: auto;
                right: 20px;
            }
        }
    </style>
</head>
<body>
<header class="top-header">
    <div class="header-left">IMS</div>
    <div class="header-right">
        <a href="home.php"><i class="fas fa-home"></i></a>
        <a href="notification_display.php"><i class="fas fa-bell"></i></a>
        <button onclick="toggleProfilePopup()"><i class="fas fa-user-circle"></i></button>
    </div>

    <div id="userProfilePopup" class="user-profile-popup">
        <h2>User Profile</h2>
        <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
        <p><strong>Full Name:</strong> <?php echo htmlspecialchars($firstname . ' ' . $lastname); ?></p>
        <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
        <p><strong>Department:</strong> <?php echo htmlspecialchars($depname); ?></p>
        <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($empid); ?></p>
        <p><strong>ROLE:</strong> <?php echo htmlspecialchars($role); ?></p>
        <button onclick="editProfile()">Edit Profile</button>
        <button class="logout-btn" onclick="logoutUser()">Logout</button> </div>
</header>

<div class="container">
    <h1>Welcome <?php echo htmlspecialchars($username); ?> to the Inventory Management System</h1>
    <p>This system helps manage the institution's resources efficiently. Please review the guidelines below:</p>

    <ul>
        <li>✅ Authorized users only can manage/request items.</li>
        <li>📦 Check availability before requesting items.</li>
        <li>⏳ Requests must include a valid reason.</li>
        <li>🚫 Repeated unjustified requests may result in restrictions.</li>
        <li>📋 Managers should approve/reject requests within 24 hours.</li>
    </ul>

    <p>Let’s ensure proper resource usage and accountability together. Thank you for being responsible!</p>

    <div class="button-container">
        <a href="avlitem.php" class="item-link">View Available Items →</a>
    </div>
</div>

<script>
    function toggleProfilePopup() {
        const popup = document.getElementById('userProfilePopup');
        popup.style.display = (popup.style.display === 'block') ? 'none' : 'block';
    }

    function editProfile() {
          window.location.href = "profile.php";
    }

    // New function for logout
    function logoutUser() {
        if (confirm("Are you sure you want to log out?")) {
            window.location.href = 'logout.php'; // Redirect to the PHP script that destroys the session
        }
    }

    // Close popup if clicked outside
    document.addEventListener('click', function(event) {
        const popup = document.getElementById('userProfilePopup');
        const userIconButton = document.querySelector('.header-right button[onclick="toggleProfilePopup()"]');

        // Check if the click is outside the popup AND not on the user icon button
        if (!popup.contains(event.target) && !userIconButton.contains(event.target)) {
            popup.style.display = 'none';
        }
    });
</script>
</body>
</html>