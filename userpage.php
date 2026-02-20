<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "iot_ims");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle delete
if (isset($_POST['delete_id'])) {
    $deleteId = $_POST['delete_id'];
    $del=$conn->query("DELETE FROM users WHERE UserID = $deleteId");
    if ($del) {
    header("Location: userpage.php?msg=User+deleted+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}
}

// Handle edit
if (isset($_POST['edit_id'])) {
    $id = $_POST['edit_id'];
    $username=$_POST['uname'];
    $fname = $_POST['fname'];
    $lname = $_POST['lastname'];
    $email = $_POST['email'];
    $phone_no = $_POST['phone_no'];
    $empid=$_POST['empid'];
   // $pwd = $_POST['password'];
    $role = $_POST['role'];

    $stmt = $conn->prepare("UPDATE users SET Username=?, Firstname=?,Lastname=?, Email=?,phone_no=?,EmployeeID=?, UserRole=? WHERE UserID=?");
    $stmt->bind_param("sssssssi",$username, $fname,$lname, $email, $phone_no,$empid,$role, $id);
    if ($stmt->execute()) {
    header("Location: userpage.php?msg=User+edited+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}
}

// Fetch items
$sql = "SELECT * FROM users";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" type="text/css" href="style.css">
  <title>userpage</title>
  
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

<div class="hed2">
<h1>users <span class="li">list</span></h1><br></div>
<div class="button-bar">
  <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
  <button class="add-link" onclick="openModal()">+ Add user</button>
</div>
</div>
<div class="filter-section">
  <div class="search-wrapper">
    <input type="text" id="searchInput" placeholder="Search by ID or Name" onkeyup="filterTable()">
    <i class="fas fa-search search-icon"></i>
  </div>
</div>
<div class="table-container">
<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>UserName</th>
      <th>first Name</th>
      <th>last Name</th>
      <th>Email</th>
      <th>Employee ID</th>
      <th>Phone number</th>
      <th>role</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody id="usertable">
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr id="item-<?php echo $row['UserID']; ?>" class="item-row">
          <form method="post" class="edit-form" id="edit-form-<?php echo $row['UserID']; ?>">
            <td><?php echo htmlspecialchars($row['UserID']); ?></td>
             <td>
              <input type="text" name="uname" value="<?php echo htmlspecialchars($row['Username']); ?>" class="editable-input" id="uname-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="fname" value="<?php echo htmlspecialchars($row['FirstName']); ?>" class="editable-input" id="fname-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="lastname" value="<?php echo htmlspecialchars($row['LastName']); ?>" class="editable-input" id="lname-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td>
              <input type="email" name="email" value="<?php echo htmlspecialchars($row['Email']); ?>" class="editable-input" id="email-<?php echo $row['UserID']; ?>" disabled>
            </td>
             <td>
              <input type="text" name="empid" value="<?php echo htmlspecialchars($row['EmployeeID']); ?>" class="editable-input" id="empid-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="phone_no" value="<?php echo htmlspecialchars($row['phone_no']); ?>" class="editable-input" id="phone-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="role" value="<?php echo htmlspecialchars($row['UserRole']); ?>" class="editable-input" id="role-<?php echo $row['UserID']; ?>" disabled>
            </td>
            <td class="action-links">
              <button type="button" class="edit-button" id="edit-button-<?php echo $row['UserID']; ?>" onclick="toggleEdit(<?php echo $row['UserID']; ?>)">Edit</button>
              <button type="submit" name="edit_id" value="<?php echo $row['UserID']; ?>" class="save-button hidden" id="save-button-<?php echo $row['UserID']; ?>">Save</button>
              <button type="button" class="cancel-button hidden" id="cancel-button-<?php echo $row['UserID']; ?>" onclick="cancelEdit(<?php echo $row['UserID']; ?>)">Cancel</button>
              <button type="submit" name="delete_id" value="<?php echo $row['UserID']; ?>" onclick="return confirm('Are you sure you want to delete this user?');" class="delete-button">Delete</button>
            </td>
          </form>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7">No items found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>
<div id="addItemModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2>Add New user</h2>
      <form action="add_user_backend.php" method="post">
  <div class="form-row">
    <div class="form-group">
      <label for="firstname">User First Name</label>
      <input type="text" id="firstname" name="firstname" required>
    </div>
    <div class="form-group">
      <label for="lastname">User Last Name</label>
      <input type="text" id="lastname" name="lastname" required>
    </div>
  </div>
    <div class="form-row">
    <div class="form-group">
      <label for="username">UserName</label>
      <input type="text" id="username" name="username" required>
    </div>
    <div class="form-group">
      <label for="empid">User employeeID</label>
      <input type="text" id="empid" name="empid" required>
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
    </div>
  </div>

  <div class="form-row">
    <div class="form-group">
      <label for="phoneNo">phone_No</label>
      <input type="tel" id="phoneNo" name="phoneNo" required>
    </div>
    <div class="form-group ">
      <label for="role">Role</label>
      <select name="role" id="role" required>
        <option value="" disabled selected>Select Role</option>
        <option value="admin">Admin</option>
        <option value="inventory manager">Inventory Manager</option>
        <option value="staff">Staff</option>
      </select>
    </div>
  </div>

  <div class="button-container">
    <button type="submit">Add User</button>
    <button type="button" onclick="closeModal()">Cancel</button>
  </div>
</form>

    </div>
</div> 
<script>
  function toggleEdit(itemId) {
    // Show the save and cancel buttons, hide the edit button
    document.getElementById('save-button-' + itemId).classList.remove('hidden');
    document.getElementById('cancel-button-' + itemId).classList.remove('hidden');
    document.getElementById('edit-button-' + itemId).classList.add('hidden');

    // Enable inputs
    document.getElementById('uname-' + itemId).disabled = false;
     document.getElementById('fname-' + itemId).disabled = false;
      document.getElementById('lname-' + itemId).disabled = false;
    document.getElementById('email-' + itemId).disabled = false;
    document.getElementById('empid-' + itemId).disabled = false;
    document.getElementById('phone-' + itemId).disabled = false;
    document.getElementById('role-' + itemId).disabled = false;
  }

  function cancelEdit(itemId) {
    // Revert to the original values and disable inputs
    document.getElementById('save-button-' + itemId).classList.add('hidden');
    document.getElementById('cancel-button-' + itemId).classList.add('hidden');
    document.getElementById('edit-button-' + itemId).classList.remove('hidden');

    // Disable inputs
    document.getElementById('uname-' + itemId).disabled = true;
     document.getElementById('fname-' + itemId).disabled = true;
      document.getElementById('lname-' + itemId).disabled = true;
    document.getElementById('email-' + itemId).disabled = true;
    document.getElementById('empid-' + itemId).disabled = true;
    document.getElementById('phone-' + itemId).disabled = true;
    document.getElementById('role-' + itemId).disabled = true;
  }

  
  function openModal() {
    document.getElementById("addItemModal").style.display = "flex";
  }

  function closeModal() {
    document.getElementById("addItemModal").style.display = "none";
  }

  // Optional: Close modal when clicking outside
  window.onclick = function(event) {
    var modal = document.getElementById("addItemModal");
    if (event.target === modal) {
      modal.style.display = "none";
    }
  }
 function filterTable() {
    const filter = searchInput.value.toLowerCase();
    const rows = usertable.getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const id = rows[i].cells[0]?.textContent.toLowerCase();
        const unameInput = rows[i].cells[1]?.querySelector('input');
        const uname = unameInput ? unameInput.value.toLowerCase() : '';
        const fnameInput = rows[i].cells[2]?.querySelector('input');
        const fname = fnameInput ? fnameInput.value.toLowerCase() : '';
        const dept = rows[i].cells[3]?.textContent?.toLowerCase() || '';

        if (
            id.includes(filter) ||
            uname.includes(filter) ||
            fname.includes(filter) ||
            dept.includes(filter)
        ) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}


</script>

</body>
</html>

<?php
$conn->close();
?>
