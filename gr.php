<?php
// Database connection
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$sql = "SELECT d.depcode AS department, DATE_FORMAT(t.TransactionDate, '%Y-%m') AS request_month, COUNT(*) AS total_requests
        FROM transactions t
        JOIN departments d ON t.DepartmentID = d.DepartmentID
        GROUP BY d.DepartmentName, DATE_FORMAT(t.TransactionDate, '%Y-%m')
        ORDER BY request_month ASC";
$result = $conn->query($sql);

// Prepare data
$data = array();
$departments = array();
$months = array();
while ($row = $result->fetch_assoc()) {
    $department = $row['department'];
    $month = $row['request_month'];
    $total_requests = $row['total_requests'];
    if (!in_array($department, $departments)) $departments[] = $department;
    if (!in_array($month, $months)) $months[] = $month;
    $data[$department][$month] = $total_requests;
}
$conn->close();
?>

<div class="custom-chart-table-wrapper">
  <!-- Chart on the Left -->
  <div class="custom-chart-container">
    <h2 class="custom-title">Department Requests Over Time</h2>
    <canvas id="myCustomChart"></canvas>
    <div id="custom-chart-legend" class="custom-chart-legend"></div>
  </div>

  <!-- Table on the Right -->
  <div class="custom-table-container">
    <h2 class="custom-title">Top Used Items</h2>
    <table class="custom-table">
      <thead>
        <tr>
          <th>Item</th>
          <th>Usage</th>
        </tr>
      </thead>
      <tbody>
<?php
// Reopen connection to fetch top used items
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$topItemsQuery = "
    SELECT i.ItemName, SUM(t.Quantity) AS total_used
    FROM transactions t
    JOIN items i ON t.ItemID = i.ItemID
    GROUP BY t.ItemID
    ORDER BY total_used DESC
    LIMIT 5
";

$topItemsResult = $conn->query($topItemsQuery);
if ($topItemsResult && $topItemsResult->num_rows > 0) {
    while ($row = $topItemsResult->fetch_assoc()) {
        echo "<tr><td>" . htmlspecialchars($row['ItemName']) . "</td><td>" . $row['total_used'] . "</td></tr>";
    }
} else {
    echo "<tr><td colspan='2'>No data found</td></tr>";
}

$conn->close();
?>
</tbody>

    </table>
  </div>
</div>

<style>
.custom-chart-table-wrapper {
  display: flex;
  /*justify-content: space-between;*/
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 30px;
  margin: 40px 0;
}

.custom-chart-container,
.custom-table-container {
  background-color: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.08);
  padding: 20px;
}

.custom-chart-container {
  flex: 1 1 600px;
  max-width: 600px;
   height: 300px; /* <-- This is the key fix */
  position: relative;
}

.custom-table-container {
  flex: 1 1 300px;
  max-width: 100%;
}

.custom-title {
  font-size: 18px;
  font-weight: 600;
  color: #2d3748;
  text-align: center;
  margin-bottom: 15px;
}

.custom-table {
  width: 100%;
  border-collapse: collapse;
}

.custom-table th,
.custom-table td {
  padding: 10px;
  text-align: left;
  border-bottom: 1px solid #e2e8f0;
  color: #4a5568;
}

.custom-table th {
  background-color: #edf2f7;
  font-weight: bold;
}

.custom-chart-legend ul {
  list-style: none;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  margin-top: 15px;
}

.custom-chart-legend li {
  display: flex;
  align-items: center;
  margin: 5px 10px;
}

.custom-chart-legend li span {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  display: inline-block;
  margin-right: 6px;
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('myCustomChart').getContext('2d');
const departments = <?php echo json_encode($departments); ?>;
const months = <?php echo json_encode($months); ?>;
const data = <?php echo json_encode($data); ?>;

const colors = [
  '#f56565', '#3182ce', '#38a169', '#d69e2e',
  '#805ad5', '#d53f8c', '#48bb78', '#ed8936',
  '#4fd1c5', '#a0aec0'
];

const datasets = departments.map((dept, i) => ({
  label: dept,
  data: months.map(month => data[dept][month] || 0),
  borderColor: colors[i % colors.length],
  backgroundColor: colors[i % colors.length],
  fill: false,
  tension: 0.4,
  pointRadius: 4
}));

const chart = new Chart(ctx, {
  type: 'line',
  data: {
    labels: months,
    datasets: datasets
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false }
    },
    scales: {
      x: {
        title: { display: true, text: 'Month' }
      },
      y: {
        title: { display: true, text: 'Requests' }
      }
    }
  }
});

// Build custom legend
const legendContainer = document.getElementById('custom-chart-legend');
const ul = document.createElement('ul');
datasets.forEach((ds, i) => {
  const li = document.createElement('li');
  li.innerHTML = `<span style="background-color:${colors[i % colors.length]}"></span>${ds.label}`;
  ul.appendChild(li);
});
legendContainer.appendChild(ul);
</script>
