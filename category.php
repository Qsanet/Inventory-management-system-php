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
    $del=$conn->query("DELETE FROM categories WHERE id = $deleteId");
    if ($del) {
    header("Location: category.php?msg=category+deleted+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}
}

// Handle edit
if (isset($_POST['edit_id'])) {
    $id = $_POST['edit_id'];
    $name = $_POST['name'];
    
   

    $stmt = $conn->prepare("UPDATE categories SET CategoryName=? WHERE Categoryid=?");
    $stmt->bind_param("si", $name,$id);
    if ($stmt->execute()) {
    header("Location: category.php?msg=category+edited+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}
}

// Fetch items
$sql = "SELECT * FROM categories";
$result = $conn->query($sql);
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <title>category List</title>
  <link rel="stylesheet" type="text/css" href="style.css">
  <style>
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
<div class="hed2">
<h1>categories <span class="li">list</span></h1><br></div>
<div class="button-bar">
  <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
  <button class="add-link" onclick="openModal()">+ Add category</button>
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
      <th>category Name</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody id="cattable">
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr id="item-<?php echo $row['CategoryID']; ?>" class="item-row">
          <form method="post" class="edit-form" id="edit-form-<?php echo $row['CategoryID']; ?>">
            <td><?php echo htmlspecialchars($row['CategoryID']); ?></td>
            <td>
              <input type="text" name="name" value="<?php echo htmlspecialchars($row['CategoryName']); ?>" class="editable-input" id="name-<?php echo $row['CategoryID']; ?>" disabled>
            </td>
            <td class="action-links">
              <button type="button" class="edit-button" id="edit-button-<?php echo $row['CategoryID']; ?>" onclick="toggleEdit(<?php echo $row['CategoryID']; ?>)">Edit</button>
              <button type="submit" name="edit_id" value="<?php echo $row['CategoryID']; ?>" class="save-button hidden" id="save-button-<?php echo $row['CategoryID']; ?>">Save</button>
              <button type="button" class="cancel-button hidden" id="cancel-button-<?php echo $row['CategoryID']; ?>" onclick="cancelEdit(<?php echo $row['CategoryID']; ?>)">Cancel</button>
              <button type="submit" name="delete_id" value="<?php echo $row['CategoryID']; ?>" onclick="return confirm('Are you sure you want to delete this item?');" class="delete-button">Delete</button>
            </td>
          </form>
        </tr>
      <?php endwhile; ?>
    <?php else: ?>
      <tr><td colspan="7">No category found.</td></tr>
    <?php endif; ?>
  </tbody>
</table>
</div>
<div id="addItemModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2>Add New category</h2>
        <form action="add_cat_backend.php" method="post">
  <div class="form-row">
    <div class="form-group">
      <label for="cateName">Category Name</label>
      <input type="text" id="cateName" name="cateName" required>
    </div>
  </div>
  <div class="button-container">
    <button type="submit">Add Category</button>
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
    document.getElementById('name-' + itemId).disabled = false;
    
  }

  function cancelEdit(itemId) {
    // Revert to the original values and disable inputs
    document.getElementById('save-button-' + itemId).classList.add('hidden');
    document.getElementById('cancel-button-' + itemId).classList.add('hidden');
    document.getElementById('edit-button-' + itemId).classList.remove('hidden');

    // Disable inputs
    document.getElementById('name-' + itemId).disabled = true;
    
  }

  
  function openModal() {
    document.getElementById("addItemModal").style.display = "flex";
  }

  function closeModal() {
    document.getElementById("addItemModal").style.display = "none";
  }
  function filterTable() {
    const filter = searchInput.value.toLowerCase();
    const rows = cattable.getElementsByTagName('tr');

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

  // Optional: Close modal when clicking outside
  window.onclick = function(event) {
    var modal = document.getElementById("addItemModal");
    if (event.target === modal) {
      modal.style.display = "none";
    }
  }

</script>

</body>
</html>

<?php
$conn->close();
?>
