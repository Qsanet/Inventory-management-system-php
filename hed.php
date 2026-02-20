<?php
// No session_start() here if it's already in dashboard.php or a config file
// Ensure any necessary PHP variables for the popup (like $_SESSION['username']) are set
// before including this file in dashboard.php.
?>
<header class="header">
    <button class="hamburger-btn" id="hamburgerBtn"><i class="fas fa-bars"></i></button>

    <div class="logo">IOT IMS</div>
    <div class="actions">
        <button class="notification-icon" onclick="window.location.href='notification_display.php'">
            <i class="fas fa-bell"></i>
            
        </button>
        <button id="userProfileToggleBtn"><i class="fas fa-user-circle"></i></button>
    </div>

    <div id="userProfilePopup" class="user-profile-popup">
        <div id="profileView">
            <h2>User Profile</h2>
            <p><strong>Username:</strong> <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'N/A'; ?></p>
            <p><strong>Full Name:</strong> <?php echo isset($_SESSION['firstname']) && isset($_SESSION['lastname']) ? htmlspecialchars($_SESSION['firstname'] . ' ' . $_SESSION['lastname']) : 'N/A'; ?></p>
            <p><strong>Email:</strong> <?php echo isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : 'N/A'; ?></p>
            <p><strong>Department:</strong> <?php echo isset($_SESSION['depname']) ? htmlspecialchars($_SESSION['depname']) : 'N/A'; ?></p>
            <p><strong>Employee ID:</strong> <?php echo isset($_SESSION['empid']) ? htmlspecialchars($_SESSION['empid']) : 'N/A'; ?></p>
            <p><strong>ROLE:</strong> <?php echo isset($_SESSION['role']) ? htmlspecialchars($_SESSION['role']) : 'N/A'; ?></p>
            <button onclick="editProfile()">Edit Profile</button>
            <button class="logout-btn" onclick="confirmLogout()">Logout</button>
        </div>

        <div id="editProfileForm" style="display: none;">
            <h2>Edit Profile</h2>
            <p>Edit form content here...</p>
            <button onclick="hideEditForm()">Cancel</button>
        </div>
    </div>
</header>