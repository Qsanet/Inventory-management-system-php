<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Profile Popup</title>
  <style>
    /* Header styles */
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
    }

    .header .logo {
      font-size: 1.5em;
      font-weight: bold;
    }
    .header .actions {
       display: flex;
       margin-right: 20%; /* pushes it more towards center-right */
    }

    .header .actions button {
         background: none;
         border: none;
         padding: 0px 30px;
         justify-content: space-between;
           color: white;
           cursor: pointer;
           font-size: 1.2em;
         transition: color 0.3s;
    }

    /* Profile Popup Styles */
    .user-profile-popup {
      display: none;
      position: fixed;
      top: 60px; /* Adjust as needed */
      right: 20px;
      background-color: #fff;
      padding: 20px;
      border: 1px solid #ddd;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      width: 300px;
      z-index: 1000;
    }

    .user-profile-popup h2 {
      margin: 0 0 10px;
      font-size: 20px;
    }

    .user-profile-popup p {
      margin: 5px 0;
    }

    .user-profile-popup button {
      background-color: #007bff;
      color: white;
      padding: 8px 15px;
      border: none;
      cursor: pointer;
      width: 100%;
      margin-top: 10px;
    }

    .user-profile-popup button:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>
  <?php
 // session_start(); // Start the session to access user data

  // Ensure that session data is available
  // if (!isset($_SESSION['email'])) {
  //   echo "Please log in first.";
  //   exit;
  // }
  ?>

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

  <!-- User Profile Popup -->
  <div id="userProfilePopup" class="user-profile-popup">
    <h2>User Profile</h2>
    <p><strong>Username:</strong> <?php echo $_SESSION['username']; ?></p>
    <p><strong>Full Name:</strong> <?php echo $_SESSION['firstname'] . ' ' . $_SESSION['lastname']; ?></p>

    <p><strong>Email:</strong> <?php echo $_SESSION['email']; ?></p>
    <p><strong>Department:</strong> <?php echo $_SESSION['depname']; ?></p>
    <p><strong>Employee ID:</strong> <?php echo $_SESSION['empid']; ?></p>
     <p><strong>ROLE:</strong> <?php echo $_SESSION['role']; ?></p>
    <button onclick="editProfile()">Edit Profile</button>
  </div>

  <script>
    function toggleProfilePopup() {
      const popup = document.getElementById('userProfilePopup');
      popup.style.display = (popup.style.display === 'block') ? 'none' : 'block';
    }

    function editProfile() {
      alert("Edit profile functionality to be implemented.");
    }

  
  function toggleProfilePopup() {
    const popup = document.getElementById('userProfilePopup');
    popup.style.display = (popup.style.display === 'block') ? 'none' : 'block';
  }

  function editProfile() {
      window.location.href = "profile.php";
  }

  // Close popup when clicking outside of it
  document.addEventListener('click', function(event) {
    const popup = document.getElementById('userProfilePopup');
    const button = event.target.closest('button');

    // Check if the click is outside the popup and not on the user icon button
    if (!popup.contains(event.target) && !(button && button.innerHTML.includes('fa-user'))) {
      popup.style.display = 'none';
    }
  });
</script>

</body>
</html>
