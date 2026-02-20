<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

// Fetch dashboard summary data
$sql = "
SELECT
    (SELECT COUNT(*) FROM items) AS total_items,
    (SELECT COUNT(*) FROM users) AS total_users,
    (SELECT COUNT(*) FROM items WHERE Quantity < 5) AS low_stock_items
  
";

$result = $conn->query($sql);

$total_items = 0;
$total_users = 0;
$low_stock_items = 0;

if ($result) {
    $row = $result->fetch_assoc();
    $total_items = $row['total_items'];
    $total_users = $row['total_users'];
    $low_stock_items = $row['low_stock_items'];
} else {
    error_log("Dashboard data fetch error: " . $conn->error);
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>IOT IMS Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
     <link rel="stylesheet" type="text/css" href="stylede.css">
    <style>
    </style>
</head>
<body>

    <div class="overlay" id="overlay"></div>

    <?php include 'sidebar.php';?>

    <div class="content-wrapper" id="contentWrapper">
        <?php include 'hed.php'; ?>

        <div class="main-content" id="mainContent">

            <div class="dashboard-title" id="dashboardSection">
                <i class="fas fa-tachometer-alt"></i>
                <h1>Dashboard</h1>
            </div>

            <div class="summary">
                <div>
                    <h3><?php echo $total_items; ?></h3>
                    <p>Total Items</p>
                    <a href="itempage.php" class="more-info">More info <i class="fas fa-arrow-right"></i></a>
                </div>
                <div>
                    <h3><?php echo $low_stock_items;?></h3>
                    <p>Low Stock</p>
                    <a href="itempage.php?filter=lowstock" class="more-info">More info <i class="fas fa-arrow-right"></i></a>
                </div>
                <div>
                    <h3><?php echo $total_users; ?></h3>
                    <p>Total Users</p>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <a href="userpage.php" class="more-info">More info <i class="fas fa-arrow-right"></i></a>
                    <?php endif; ?>
                </div>
                
            </div>

            <?php include 'charts.php'; ?>
            <?php include 'gr.php'; ?>

        </div>
    </div> <script>
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('toggleBtn');
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const overlay = document.getElementById('overlay');
        const contentWrapper = document.getElementById('contentWrapper');
        const mainContent = document.getElementById('mainContent');
        const userProfilePopup = document.getElementById('userProfilePopup');
        const userProfileToggleBtn = document.getElementById('userProfileToggleBtn');

        // --- Sidebar Functions ---
        function openSidebar() {
            sidebar.classList.add('expanded');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            sidebar.classList.remove('expanded');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }

        // --- Profile Popup Functions ---
        function toggleProfilePopup() {
            if (userProfilePopup.style.display === 'block') {
                userProfilePopup.style.display = 'none';
            } else {
                userProfilePopup.style.display = 'block';
                // Close sidebar if it's open on mobile when profile popup opens
                if (window.innerWidth <= 768 && sidebar.classList.contains('expanded')) {
                    closeSidebar();
                }
            }
        }

        function editProfile() {
           window.location.href = "profile.php";
            userProfilePopup.style.display = 'none'; // Close popup after action
        }

        function confirmLogout() {
            if (confirm("Are you sure you want to log out?")) {
                window.location.href = "logout.php";
            }
        }

        // --- User Management Function (called from sidebar) ---
        function handleUserClick(role) {
            if (role === 'admin') {
                window.location.href = 'userpage.php';
            } else if (role === 'inventory_manager') {
                alert("❌ You are not authorized to access this section.");
            } else {
                alert("⚠️ Unknown role or not logged in.");
            }
        }

        // --- Adjust Content Wrapper for Desktop Sidebar ---
        function adjustContentWrapper() {
            if (window.innerWidth > 768) {
                if (sidebar.classList.contains('expanded')) {
                    contentWrapper.style.marginLeft = '200px';
                    contentWrapper.style.width = 'calc(100% - 200px)';
                } else {
                    contentWrapper.style.marginLeft = '60px';
                    contentWrapper.style.width = 'calc(100% - 60px)';
                }
            } else { // Mobile
                contentWrapper.style.marginLeft = '0';
                contentWrapper.style.width = '100%';
            }
        }

        // --- Event Listeners ---

        // Hamburger button click (for mobile sidebar)
        if (hamburgerBtn) {
            hamburgerBtn.addEventListener('click', () => {
                if (window.innerWidth <= 768) {
                    openSidebar();
                    userProfilePopup.style.display = 'none'; // Close profile popup if open
                }
            });
        }

        // Overlay click (to close mobile sidebar)
        overlay.addEventListener('click', closeSidebar);

        // Sidebar's own toggle button click (for desktop sidebar)
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                if (window.innerWidth > 768) {
                    sidebar.classList.toggle('expanded');
                    adjustContentWrapper(); // Call new function to adjust wrapper
                } else {
                    closeSidebar(); // On mobile, this button also closes the sidebar
                }
            });
        }

        // User Profile Toggle Button click (from hed.php)
        if (userProfileToggleBtn) {
            userProfileToggleBtn.addEventListener('click', toggleProfilePopup);
        }

        // Close profile popup when clicking outside of it
        document.addEventListener('click', function(event) {
            if (userProfilePopup.style.display === 'block' &&
                !userProfilePopup.contains(event.target) &&
                !userProfileToggleBtn.contains(event.target)) {
                userProfilePopup.style.display = 'none';
            }
        });

        // --- Responsive Behavior on Window Resize ---
        window.addEventListener('resize', () => {
            const currentWidth = window.innerWidth;

            if (currentWidth > 768) { // Desktop layout
                closeSidebar(); // Ensure mobile sidebar state is reset
                sidebar.classList.remove('expanded'); // Default to collapsed on desktop
                adjustContentWrapper(); // Set desktop initial margin
                if (toggleBtn) toggleBtn.style.display = 'flex';
                if (hamburgerBtn) hamburgerBtn.style.display = 'none';

            } else { // Mobile layout
                closeSidebar();
                adjustContentWrapper(); // Reset mobile margin
                if (toggleBtn) toggleBtn.style.display = 'none';
                if (hamburgerBtn) hamburgerBtn.style.display = 'block';
            }
            userProfilePopup.style.display = 'none'; // Close profile popup on resize
        });

        // --- Initial Setup on Page Load ---
        document.addEventListener('DOMContentLoaded', () => {
            const initialWidth = window.innerWidth;

            if (initialWidth > 768) { // Desktop initial setup
                sidebar.classList.remove('expanded');
                adjustContentWrapper(); // Set initial desktop margin
                if (toggleBtn) toggleBtn.style.display = 'flex';
                if (hamburgerBtn) hamburgerBtn.style.display = 'none';
            } else { // Mobile initial setup
                sidebar.classList.remove('expanded');
                adjustContentWrapper(); // Set initial mobile margin
                if (toggleBtn) toggleBtn.style.display = 'none';
                if (hamburgerBtn) hamburgerBtn.style.display = 'block';
            }
            userProfilePopup.style.display = 'none';
        });
    </script>
</body>
</html>