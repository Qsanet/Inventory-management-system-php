<aside class="sidebar" id="sidebar">
    <div class="toggle-btn" id="toggleBtn">
        <p>--</p>
    </div>

    <div class="sidebar-links">
        <a href="dashboard.php" id="dashboardLink"><i class="fas fa-chart-line"></i><span>Dashboard</span></a>
        <a href="itempage.php"><i class="fas fa-archive"></i><span>Item</span></a>
        <a href="category.php"><i class="fas fa-list"></i><span>Categories</span></a>

        <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'inventory_manager')): ?>
            <a href="#" onclick="handleUserClick('<?php echo $_SESSION['role']; ?>')">
                <i class="fas fa-users"></i><span>Users</span>
            </a>
        <?php endif; ?>
        
           
        <a href="notification_display.php"><i class="fas fa-envelope"></i><span>Notification</span></a>
        <a href="report.php"><i class="fas fa-file-alt"></i><span>Report</span></a>
        <a href="profile.php"><i class="fas fa-user"></i><span>profile</span></a>
        <a href="#" onclick="confirmLogout()" class="logout"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
    </div>
</aside>