<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "iot_ims");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message='';

// Handle delete
if (isset($_POST['delete_id'])) {
    $deleteId = $_POST['delete_id'];
    // 1. Delete dependent records from purchaseorderitemdetails first
    
   $del= $conn->query("DELETE FROM items WHERE ItemID = $deleteId");
  if($del){
    header("Location: itempage.php?msg=item+deleted+successfully");
    exit();
  }else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
 }
}
// Handle edit
if (isset($_POST['edit_id'])) {
    $id = $_POST['edit_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $quantity = $_POST['quantity'];
    $category = $_POST['category'];
    $unit = $_POST['unit'];
    $supid = $_POST['supplierID'];
    $prp = $_POST['prp'];
    $locationid = $_POST['locationid'];

    $stmt = $conn->prepare("UPDATE items SET ItemName=?, Description=?, quantity=?, CategoryID=?, UnitOfMeasure=?, SupplierID=?, PurchasePrice=?, locationID=? WHERE ItemID=?");
    $stmt->bind_param("ssissidii", $name, $description, $quantity, $category, $unit, $supid, $prp, $locationid, $id);
    
    if ($stmt->execute()) {
    header("Location: itempage.php?msg=item+updated+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}
}

// Fetch items
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';

if ($filter === 'lowstock') {
    // Only show items with quantity < 5
    $sql = "SELECT * FROM items WHERE quantity < 5";
} else {
    // Default: show all items
    $sql = "SELECT * FROM items";
}
$result = $conn->query($sql);

// Handle Add New Item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['itemName'], $_POST['Quantity'], $_POST['un'], $_POST['Category'], $_POST['supid'], $_POST['prp'], $_POST['locid'], $_POST['Description'])) {
    // Get the data from the form
    $itemName = $_POST['itemName'];
    $quantity = $_POST['Quantity'];
    $unit = $_POST['un'];
    $category = $_POST['Category'];
    $supid = $_POST['supid'];
    $prp = $_POST['prp'];
    $locationid = $_POST['locid'];
    $description = $_POST['Description'];

    // Prepare the SQL query to insert data into the items table
    $stmt = $conn->prepare("INSERT INTO items (itemname, quantity, UnitOfMeasure, categoryid, supplierid, purchaseprice, locationid, description)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    // Bind parameters for the query
    $stmt->bind_param("siissdss", $itemName, $quantity, $unit, $category, $supid, $prp, $locationid, $description);

    // Execute the query
   if ($stmt->execute()) {
    header("Location: itempage.php?msg=item+added+successfully");
    exit();
} else {
    header("Location: your_form_page.php?msg=Error:+".urlencode($stmt->error));
    exit();
}

    // Close the statement and connection
    $stmt->close();
    // It's generally better to close the connection only once at the very end of the script
    // $conn->close(); // Removed here, moved to the end
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" type="text/css" href="style.css">
  <title>Items List</title>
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
<h1>ITEMS <span class="li">list</span></h1><br></div>
<div class="button-bar">
  <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
  <button class="add-link" onclick="openModal()">+ Add Item</button>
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
      <th>Item Name</th>
      <th>Description</th>
      <th>Quantity</th>
      <th>Unit</th>
      <th>CategoryID</th>
      <th>supplierID</th>
      <th>purchase price</th>
      <th>LocationID</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody id="itemtable">
    <?php if ($result->num_rows > 0): ?>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr id="item-<?php echo $row['ItemID']; ?>" class="item-row">
          <form method="post" class="edit-form" id="edit-form-<?php echo $row['ItemID']; ?>">
            <td><?php echo htmlspecialchars($row['ItemID']); ?></td>
            <td>
              <input type="text" name="name" value="<?php echo htmlspecialchars($row['ItemName']); ?>" class="editable-input" id="name-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="description" value="<?php echo htmlspecialchars($row['Description']); ?>" class="editable-input" id="description-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td>
              <input type="number" name="quantity" value="<?php echo htmlspecialchars($row['Quantity']); ?>" class="editable-input" id="quantity-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td>
            <input type="text" name="unit" value="<?php echo htmlspecialchars($row['UnitOfMeasure']); ?>" class="editable-input" id="unit-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="category" value="<?php echo htmlspecialchars($row['CategoryID']); ?>" class="editable-input" id="category-<?php echo $row['ItemID']; ?>" disabled>
            </td>
             <td>
              <input type="text" name="supplierID" value="<?php echo htmlspecialchars($row['SupplierID']); ?>" class="editable-input" id="supid-<?php echo $row['ItemID']; ?>" disabled>
            </td>
             <td>
              <input type="number" name="prp" value="<?php echo htmlspecialchars($row['PurchasePrice']); ?>" class="editable-input" id="prp-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td>
              <input type="text" name="locationid" value="<?php echo htmlspecialchars($row['LocationID']); ?>" class="editable-input" id="location-<?php echo $row['ItemID']; ?>" disabled>
            </td>
            <td class="action-links">
              <button type="button" class="edit-button" id="edit-button-<?php echo $row['ItemID']; ?>" onclick="toggleEdit(<?php echo $row['ItemID']; ?>)">Edit</button>
              <button type="submit" name="edit_id" value="<?php echo $row['ItemID']; ?>" class="save-button hidden" id="save-button-<?php echo $row['ItemID']; ?>">Save</button>
              <button type="button" class="cancel-button hidden" id="cancel-button-<?php echo $row['ItemID']; ?>" onclick="cancelEdit(<?php echo $row['ItemID']; ?>)">Cancel</button>
              <button type="submit" name="delete_id" value="<?php echo $row['ItemID']; ?>" onclick="return confirm('Are you sure you want to delete this item?');" class="delete-button">Delete</button>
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
    <h2>Add New Item</h2>
    <form action="itempage.php" method="post">
      
      <div class="form-row">
        <div class="form-group">
          <label for="itemName">Item Name</label>
          <input type="text" id="itemName" name="itemName" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group quantity-unit-group">
          <label for="Quantity">Quantity</label>
          <div class="quantity-unit-wrapper">
            <input type="number" id="Quantity" name="Quantity" required>
            <select type="text" id="UnitOfMeasurement" name="un" required>
              <option value="">Unit</option>
              <option value="pcs">pcs</option>
              <option value="box">box</option>
              <option value="pack">pack</option>
              <option value="set">set</option>
              <option value="dozen">dozen</option>
              <option value="g">g</option>
              <option value="kg">kg</option>
              <option value="ml">ml</option>
              <option value="L">L</option>
              <option value="bottle">bottle</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="Category">Category ID</label>
          <input type="number" id="Category" name="Category" required>
        </div>
        <div class="form-group">
          <label for="supid">Supplier ID</label>
          <input type="text" id="supid" name="supid" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="prp">Purchase Price</label>
          <input type="text" id="prp" name="prp" required>
        </div>
        <div class="form-group">
          <label for="locationid">LocationID</label>
          <input type="number" id="Location" name="locid" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group full-width">
          <label for="Description">Description</label>
          <textarea id="Description" name="Description" rows="4" required></textarea>
        </div>
      </div>

      <div class="button-container">
        <button type="submit">Add Item</button>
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
    document.getElementById('description-' + itemId).disabled = false;
    document.getElementById('quantity-' + itemId).disabled = false;
    document.getElementById('category-' + itemId).disabled = false;
    document.getElementById('location-' + itemId).disabled = false;
     document.getElementById('unit-' + itemId).disabled = false;
     document.getElementById('supid-' + itemId).disabled = false;
      document.getElementById('prp-' + itemId).disabled = false;
  }

  function cancelEdit(itemId) {
    // Revert to the original values and disable inputs
    document.getElementById('save-button-' + itemId).classList.add('hidden');
    document.getElementById('cancel-button-' + itemId).classList.add('hidden');
    document.getElementById('edit-button-' + itemId).classList.remove('hidden');

    // Disable inputs
    document.getElementById('name-' + itemId).disabled = true;
    document.getElementById('description-' + itemId).disabled = true;
    document.getElementById('quantity-' + itemId).disabled = true;
    document.getElementById('category-' + itemId).disabled = true;
    document.getElementById('location-' + itemId).disabled = true;
     document.getElementById('unit-' + itemId).disabled = true;
     document.getElementById('supid-' + itemId).disabled = true;
      document.getElementById('prp-' + itemId).disabled = true;
  }

  
  function openModal() {
    document.getElementById("addItemModal").style.display = "flex";
  }

  function closeModal() {
    document.getElementById("addItemModal").style.display = "none";
  }
  function filterTable() {
    const filter = searchInput.value.toLowerCase();
    const rows = itemtable.getElementsByTagName('tr');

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