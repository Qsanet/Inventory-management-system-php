<?php
session_start();
$conn = new mysqli("localhost", "root", "", "iot_ims");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user session data is available
if (!isset($_SESSION['email'])) {
    // Redirect to login page or display an error if session data is missing
    echo "Please log in first.";
    exit;
}

$user_id = $_SESSION['user_id'];
$firstname = $_SESSION['firstname'];
$lastname = $_SESSION['lastname'];
$email = $_SESSION['email'];
$username = $_SESSION['username'];
$depname = $_SESSION['depname'];
$empid = $_SESSION['empid'];
$role = $_SESSION['role'];

$sql = "SELECT i.*, c.CategoryName
FROM items i
JOIN categories c ON i.CategoryID = c.CategoryID;";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Item List</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"/>
    <style>
        /* General Body Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f7fc;
            margin: 0;
            padding-top: 60px; /* Adjust for fixed header */
            color: #333;
        }

        /* Header Styles */
        .header {
            background-color: #283046;
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            border-bottom: 2px solid white;
            box-sizing: border-box; /* Include padding in width */
        }

        .header .logo {
            font-size: 1.5em;
            font-weight: bold;
        }

        .header .actions {
            display: flex;
            align-items: center;
        }

        .header .actions button {
            background: none;
            border: none;
            padding: 0 15px;
            color: white;
            cursor: pointer;
            font-size: 1.2em;
            transition: color 0.3s;
        }

        .header .actions button:hover {
            color: #00c2ff;
        }

        /* Profile Popup Styles */
        .user-profile-popup {
            display: none;
            position: fixed;
            top: 60px; /* Below the header */
            right: 20px;
            background-color: #fff;
            padding: 20px;
            border: 1px solid #ddd;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            width: 280px;
            z-index: 1000;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .user-profile-popup h2 {
            margin: 0 0 15px;
            font-size: 22px;
            color: #283046;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .user-profile-popup p {
            margin: 8px 0;
            font-size: 0.95em;
            line-height: 1.4;
        }

        .user-profile-popup strong {
            color: #555;
        }

        .user-profile-popup button {
            background-color: #007bff;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
            transition: background-color 0.3s ease;
            font-size: 1em;
        }

        .user-profile-popup button:hover {
            background-color: #0056b3;
        }

        /* Page Content Styles */
        .hed2 h1 {
            background-color: #00c2ff;
            color: white;
            padding: 20px;
            text-align: center;
            width: 100%;
            margin: 0; /* Remove top margin as padding handles space */
            font-size: 28px;
            box-sizing: border-box;
        }

        .hed2 .li {
            color: #1f2b3e;
        }

        .button-bar {
            background: rgba(255, 255, 255, 0.8); /* Semi-transparent */
            padding: 10px 20px;
            box-shadow: 0px 1px 4px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 60px; /* Below the header */
            left: 0;
            width: 100%;
            z-index: 90;
            box-sizing: border-box;
            backdrop-filter: blur(5px); /* Frosted glass effect */
        }

        .back-button {
            text-decoration: none;
            background: #1f2b3e;
            color: white;
            padding: 10px 16px;
            border-radius: 5px;
            font-weight: bold;
            transition: background 0.3s;
            display: inline-block; /* Allows padding and margin */
        }

        .back-button:hover {
            background: #00c2ff;
        }

        .filter-section {
            display: flex;
            justify-content: center; /* Center the search input */
            margin-top: 40px; /* Space for fixed button bar */
            margin-bottom: 20px;
            padding: 0 20px;
        }

        .search-wrapper {
            position: relative;
            width: 100%;
            max-width: 400px; /* Limit search input width */
        }

        .search-wrapper input {
            width: 100%;
            padding: 8px 40px 12px 15px; /* right padding for the icon */
            border: 1px solid #ccc;
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 1em;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            outline: none;
        }

        .search-wrapper input:focus {
            border-color: #00b4d8;
            box-shadow: 0 0 0 3px rgba(0, 180, 216, 0.2);
        }

        .search-wrapper .search-icon {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            pointer-events: none;
        }

        #itemsTable {
            width: 95%;
            margin: 30px auto;
            border-collapse: collapse;
            background: white;
            box-shadow: 0px 2px 10px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden; /* Ensures rounded corners for table */
        }

        #itemsTable th, #itemsTable td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        #itemsTable th {
            background: #1f2b3e;
            color: white;
            position: sticky; /* Sticky header for table */
            top: 0;
            z-index: 50;
        }

        #itemsTable tbody tr:nth-child(even) {
            background: #f9f9f9;
        }

        #itemsTable tbody tr:hover {
            background-color: #eef;
        }

        #itemsTable button {
            background-color: #00c2ff;
            color: white;
            border: none;
            padding: 8px 14px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        #itemsTable button:hover {
            background-color: #0086b3;
        }

        .low-stock {
            color: red;
            font-weight: bold;
        }

        /* Modal Styles */
        #requestModal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            display: none; 
            justify-content: center;
            align-items: center;
            z-index: 999;
        }

        #requestModal .modal-content {
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            width: 90%; /* Responsive width */
            max-width: 450px;
            box-shadow: 0px 4px 20px rgba(0,0,0,0.2);
            box-sizing: border-box;
        }

        #requestModal h2 {
            margin-top: 0;
            color: #1f2b3e;
            text-align: center;
            margin-bottom: 20px;
        }

        #requestModal label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }

        #requestModal input[type="text"],
        #requestModal input[type="number"],
        #requestModal textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box; /* Include padding in width */
            font-size: 1em;
        }

        #requestModal button[type="submit"],
        #requestModal button[type="button"] {
            padding: 10px 16px;
            margin-right: 10px;
            border: none;
            border-radius: 5px;
            background: #1f2b3e;
            color: white;
            cursor: pointer;
            font-size: 1em;
            transition: background 0.3s ease;
        }

        #requestModal button[type="submit"]:hover {
            background: #00c2ff;
        }

        #requestModal button[type="button"] {
            background: #e74c3c; /* Red for cancel */
        }

        #requestModal button[type="button"]:hover {
            background: #c0392b;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .header .actions {
                margin-right: 0; /* Remove margin for smaller screens */
            }

            .header .actions button {
                padding: 0 10px;
            }

            .user-profile-popup {
                width: 90%; /* Wider on smaller screens */
                right: 5%;
                left: 5%;
                top: 60px;
            }

            #itemsTable {
                width: 98%;
                margin: 20px auto;
                font-size: 0.9em; /* Smaller font for table */
            }

            #itemsTable th, #itemsTable td {
                padding: 8px 10px;
            }

            .filter-section {
                padding: 0 10px;
            }

            .search-wrapper {
                max-width: 100%; /* Full width search */
            }

            #requestModal .modal-content {
                width: 95%;
                padding: 20px;

            }
        }

        @media (max-width: 480px) {
            .header .logo {
                font-size: 1.2em;
            }

            .header .actions button {
                font-size: 1em;
                padding: 0 8px;
            }

            .hed2 h1 {
                font-size: 24px;
                padding: 15px;
            }

            .button-bar {
                padding: 8px 15px;
            }

            .back-button {
                padding: 8px 12px;
                font-size: 0.9em;
            }

            #itemsTable th, #itemsTable td {
                padding: 6px 8px;
            }
        }
    </style>
</head>
<body>
  <?php if (isset($_GET['msg'])): ?>
  <div id="popupMessage" class="popup">
    <span class="popup-text"><?php echo htmlspecialchars($_GET['msg']); ?></span>
    <button class="popup-close" onclick="closePopup()">×</button>
  </div>
  <script>
    function closePopup() {
      document.getElementById('popupMessage').style.display = 'none';
    }

    // Auto-close after 5 seconds
    setTimeout(closePopup, 5000);
  </script>
<?php endif; ?>

    <div class="header">
        <div class="logo">IOT IMS</div>
        <div class="actions">
            <button class="notification-icon" onclick="window.location.href='notification_display.php'">
                <i class="fas fa-bell"></i>
                <span class="notification-badge" id="notif-count"></span>
            </button>
            <button onclick="toggleProfilePopup()"><i class="fas fa-user"></i></button>
        </div>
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
    </div>

    <div class="button-bar">
        <a href="home.php" class="back-button">← Back to Home page</a>
    </div>

    <div class="hed2">
        <h1>ITEMS <span class="li">list</span></h1><br>
    </div>

    <div class="filter-section">
        <div class="search-wrapper">
            <input type="text" id="searchInput" placeholder="Search by ID, Name or Category" onkeyup="filterTable()">
            <i class="fas fa-search search-icon"></i>
        </div>
    </div>

    <div style="overflow-x:auto;"> <table id="itemsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Item Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Category</th>
                    <th>Location</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['ItemID']) ?></td>
                        <td><?= htmlspecialchars($row['ItemName']) ?></td>
                        <td><?= htmlspecialchars($row['Description']) ?></td>
                        <td><?= htmlspecialchars($row['Quantity']) ?></td>
                        <td><?= htmlspecialchars($row['CategoryName']) ?></td>
                        <td><?= htmlspecialchars($row['LocationID']) ?></td>
                        <td>
                            <?php if($row['Quantity'] > 3): ?>
                                <button onclick="openRequestForm('<?= htmlspecialchars($row['ItemID']) ?>', '<?= htmlspecialchars($row['ItemName']) ?>')">Request</button>
                            <?php else: ?>
                                <span class="low-stock">Low Stock</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center;">No items found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div id="requestModal">
        <div class="modal-content">
            <h2>Request Item</h2>
            <form action="notification_handler.php" method="POST">
                <input type="hidden" name="item_id" id="modal_item_id">
                <input type="hidden" name="staff_id" value="<?= htmlspecialchars($user_id) ?>">

                <label for="modal_firstname">First Name</label>
                <input type="text" name="firstname" id="modal_firstname" value="<?= htmlspecialchars($firstname) ?>" readonly>

                <label for="modal_lastname">Last Name</label>
                <input type="text" name="lastname" id="modal_lastname" value="<?= htmlspecialchars($lastname) ?>" readonly>

                <label for="modal_item_name">Item Name</label>
                <input type="text" name="itemname" id="modal_item_name" readonly>

                <label for="quantity_requested">Quantity (max 3)</label>
                <input type="number" name="quantity_requested" id="quantity_requested" max="3" min="1" required>

                <label for="reason">Reason</label>
                <textarea name="reason" id="reason" rows="4" required></textarea>

                <button type="submit" name="submit_item_request">Submit Request</button>
                <button type="button" onclick="closeRequestForm()">Cancel</button>
            </form>
        </div>
    </div>

    <script>
        function toggleProfilePopup() {
            const popup = document.getElementById('userProfilePopup');
            popup.style.display = (popup.style.display === 'block') ? 'none' : 'block';
        }

        function editProfile() {
            alert("Edit profile functionality to be implemented.");
            // In a real application, you'd redirect to an edit profile page or open another modal.
        }

        // Close popup when clicking outside of it
        document.addEventListener('click', function(event) {
            const popup = document.getElementById('userProfilePopup');
            const userIconButton = document.querySelector('.header .actions button:last-child'); // Targeting the user icon button

            // Check if the click is outside the popup AND not on the user icon button
            if (!popup.contains(event.target) && !userIconButton.contains(event.target)) {
                popup.style.display = 'none';
            }
        });

        function openRequestForm(itemId, itemName) {
            document.getElementById('modal_item_id').value = itemId;
            document.getElementById('modal_item_name').value = itemName;
            document.getElementById('requestModal').style.display = 'flex'; // Use 'flex' for proper centering
        }

        function closeRequestForm() {
            document.getElementById('requestModal').style.display = 'none';
        }

        function filterTable() {
            const searchInput = document.getElementById('searchInput');
            const filter = searchInput.value.toLowerCase();
            const itemsTable = document.getElementById('itemsTable');
            const rows = itemsTable.getElementsByTagName('tr');

            // Start from index 1 to skip the table header row
            for (let i = 1; i < rows.length; i++) {
                const id = rows[i].cells[0].textContent.toLowerCase();
                const name = rows[i].cells[1].textContent.toLowerCase();
                const category = rows[i].cells[4].textContent.toLowerCase(); // Assuming Category is at index 4

                if (id.includes(filter) || name.includes(filter) || category.includes(filter)) {
                    rows[i].style.display = '';
                } else {
                    rows[i].style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>