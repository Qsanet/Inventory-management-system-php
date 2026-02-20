<?php
// --- DATABASE CONNECTION ---
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- DATE RANGE HANDLING ---
$start_date = date('Y-m-01'); // First day of the current month
$end_date = date('Y-m-t');   // Last day of the current month

if (isset($_POST['start_date']) && !empty($_POST['start_date']) && isset($_POST['end_date']) && !empty($_POST['end_date'])) {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
}

// --- DATA FETCHING ---

// KPI: Total Unique Items
$total_items_result = $conn->query("SELECT COUNT(DISTINCT ItemID) AS total_items FROM items");
$total_items = $total_items_result ? $total_items_result->fetch_assoc()['total_items'] : 0;

// KPI: Total Quantity On Hand
$total_quantity_result = $conn->query("SELECT SUM(Quantity) AS total_quantity FROM items");
$total_quantity = $total_quantity_result ? $total_quantity_result->fetch_assoc()['total_quantity'] : 0;

// KPI: Total Categories
$total_categories_result = $conn->query("SELECT COUNT(DISTINCT categoryID) AS total_categories FROM categories");
$total_categories = $total_categories_result ? $total_categories_result->fetch_assoc()['total_categories'] : 0;

// Bar Chart: Most Used Item Categories (Monthly)
$query_bar = "
    SELECT c.categoryName AS category_name, SUM(t.Quantity) AS total_issued
    FROM Transactions t
    JOIN items i ON t.ItemID = i.ItemID
    JOIN categories c ON i.categoryID = c.categoryID
    WHERE t.TransactionDate BETWEEN '$start_date' AND '$end_date'
    GROUP BY c.categoryName
    ORDER BY total_issued DESC
    LIMIT 5
";
$result_bar = $conn->query($query_bar);
$bar_categories = [];
$bar_quantities = [];
if ($result_bar) {
    while ($row = $result_bar->fetch_assoc()) {
        $bar_categories[] = $row['category_name'];
        $bar_quantities[] = (int)$row['total_issued'];
    }
}

// Pie Chart: Item Category Stock Distribution
$query_pie = "
    SELECT c.categoryName AS category_name, SUM(i.Quantity) AS total_stock
    FROM items i
    JOIN categories c ON i.categoryID = c.categoryID
    GROUP BY c.categoryName
    ORDER BY total_stock DESC
";
$result_pie = $conn->query($query_pie);
$pie_labels = [];
$pie_values = [];
if ($result_pie) {
    while ($row = $result_pie->fetch_assoc()) {
        $pie_labels[] = $row['category_name'];
        $pie_values[] = (int)$row['total_stock'];
    }
}

// Table: Top 5 Most Used Items
$query_top_items = "
    SELECT i.ItemName, SUM(t.Quantity) AS total_used
    FROM transactions t
    JOIN items i ON t.ItemID = i.ItemID
    WHERE t.TransactionDate BETWEEN '$start_date' AND '$end_date'
    GROUP BY i.ItemID, i.ItemName
    ORDER BY total_used DESC
    LIMIT 5
";
$top_items_result = $conn->query($query_top_items);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Overview with Actions</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; /* Remove default margin */
            padding-top: 60px; /* Add padding to prevent content overlap by fixed button */
            background-color: #f4f4f4; 
            color: #333; 
        }
        .fixed-back-button {
            position: fixed;
            top: 15px;
            left: 15px;
            background-color: rgba(0, 0, 0, 0.6); /* Transparent black */
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
            z-index: 1000; /* Ensure it's above other content */
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        .fixed-back-button:hover {
            background-color: rgba(0, 0, 0, 0.8);
        }

        .container { 
            max-width: 1000px; 
            margin: 20px auto; /* Keep margin for centering */
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 0 10px rgba(0,0,0,0.1); 
        }
        h1, h2 { color: #333; text-align: center; }
        
        .action-buttons-container {
            text-align: center;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f0f0f0;
            border-radius: 5px;
        }
        .action-buttons-container button {
            padding: 10px 15px;
            margin: 5px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        .action-buttons-container button#printReportBtn {
            background-color: #3498db; /* Blue */
            color: white;
        }
        .action-buttons-container button#printReportBtn:hover {
            background-color: #2980b9;
        }
        .action-buttons-container button#downloadPdfBtn {
            background-color: #e74c3c; /* Red */
            color: white;
        }
        .action-buttons-container button#downloadPdfBtn:hover {
            background-color: #c0392b;
        }
        
        .filters { margin-bottom: 20px; padding: 15px; background-color: #e9e9e9; border-radius: 5px; text-align: center; }
        .filters label { margin-right: 5px; font-weight: bold; }
        .filters input[type="date"], .filters input[type="submit"] { padding: 8px; margin: 5px; border-radius: 4px; border: 1px solid #ccc; }
        .filters input[type="submit"] { background-color: #5cb85c; color: white; cursor: pointer; border: none; }
        .filters input[type="submit"]:hover { background-color: #4cae4c; }
        
        .kpi-container { display: flex; justify-content: space-around; flex-wrap: wrap; margin-bottom: 30px; }
        .kpi-card { background: #f9f9f9; border: 1px solid #ddd; border-radius: 5px; padding: 15px; text-align: center; margin: 10px; flex: 1; min-width: 150px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .kpi-card h3 { margin-top: 0; font-size: 1em; color: #555; }
        .kpi-card p { font-size: 1.8em; font-weight: bold; margin-bottom: 0; color: #283046; }

        .charts-container { display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 30px; }
        .chart-widget { flex: 1; min-width: 300px; margin: 10px; padding: 15px; background: #fff; border: 1px solid #ddd; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .chart-widget h3 { text-align: center; margin-top: 0; margin-bottom:15px; font-size: 1.2em; }
        .chart-container { height: 250px; }

        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #5cb85c; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }

        .report-info { text-align: center; margin-bottom: 20px; font-size: 0.9em; color: #666; }

        /* Styles for printing - hide buttons */
        @media print {
            .fixed-back-button, .action-buttons-container, .filters {
                display: none !important;
            }
            body {
                padding-top: 0; /* Reset padding for print */
                margin: 20px; /* Add some margin for print */
            }
            .container {
                box-shadow: none;
                border: 1px solid #ccc; /* Optional: add a border for print */
            }
        }

        @media (max-width: 768px) {
            .charts-container, .kpi-container { flex-direction: column; }
            .chart-widget, .kpi-card { min-width: 90%; margin: 10px auto; }
            .fixed-back-button { font-size: 12px; padding: 8px 12px; }
        }
    </style>
</head>
<body>
    <a href="dashboard.php" class="fixed-back-button">&larr; Back to Dashboard</a>

    <div class="container" id="reportContentToDownload"> <h1>Inventory Performance Overview</h1>
        <div class="report-info">
            Reporting Period: <?php echo date('M d, Y', strtotime($start_date)); ?> to <?php echo date('M d, Y', strtotime($end_date)); ?><br>
            Generated on: <?php echo date('Y-m-d H:i:s'); ?>
        </div>

        <div class="action-buttons-container">
            <button id="printReportBtn">Print Report</button>
            <button id="downloadPdfBtn">Download PDF</button>
        </div>

        <div class="filters">
            <form method="POST">
                <label for="start_date">Start Date:</label>
                <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                <label for="end_date">End Date:</label>
                <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                <input type="submit" value="Apply Filter">
            </form>
        </div>

        <h2>Key Metrics</h2>
        <div class="kpi-container">
            <div class="kpi-card">
                <h3>Total Unique Items</h3>
                <p><?php echo number_format($total_items); ?></p>
            </div>
            <div class="kpi-card">
                <h3>Total Quantity On Hand</h3>
                <p><?php echo number_format($total_quantity); ?> units</p>
            </div>
            <div class="kpi-card">
                <h3>Total Categories</h3>
                <p><?php echo number_format($total_categories); ?></p>
            </div>
        </div>

        <div class="charts-container">
            <div class="chart-widget">
                <h3>Top 5 Used Item Categories</h3>
                <div class="chart-container">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
            <div class="chart-widget">
                <h3>Stock Distribution by Category</h3>
                <div class="chart-container">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="chart-widget">
            <h3>Top 5 Most Used Items</h3>
            <table>
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Total Usage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($top_items_result && $top_items_result->num_rows > 0) {
                        while ($row = $top_items_result->fetch_assoc()) {
                            echo "<tr><td>" . htmlspecialchars($row['ItemName']) . "</td><td>" . number_format($row['total_used']) . "</td></tr>";
                        }
                    } else {
                        echo "<tr><td colspan='2'>No usage data found for the selected period.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
         <div style="text-align:center; margin-top:20px; font-size:0.8em; color:#777;">
            <p>Note on Automatic Downloads: Truly automatic monthly downloads to a specific folder are best handled by server-side automation (e.g., cron jobs) due to browser security limitations. This page allows manual PDF download.</p>
        </div>
    </div>

    <script>
        // Bar Chart
        const barCtx = document.getElementById('barChart').getContext('2d');
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($bar_categories); ?>,
                datasets: [{
                    label: 'Units Issued',
                    data: <?php echo json_encode($bar_quantities); ?>,
                    backgroundColor: 'rgba(75, 192, 192, 0.7)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { display: true, position: 'top' } }
            }
        });

        // Pie Chart
        const pieCtx = document.getElementById('pieChart').getContext('2d');
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode($pie_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($pie_values); ?>,
                    backgroundColor: [
                        'rgba(255, 99, 132, 0.7)',
                        'rgba(54, 162, 235, 0.7)',
                        'rgba(255, 206, 86, 0.7)',
                        'rgba(75, 192, 192, 0.7)',
                        'rgba(153, 102, 255, 0.7)'
                    ],
                    borderColor: '#fff',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: true, position: 'right' } }
            }
        });

        // Print Report Functionality
        document.getElementById('printReportBtn').addEventListener('click', function() {
            window.print();
        });

        // PDF Download Functionality
        document.getElementById('downloadPdfBtn').addEventListener('click', function() {
            const reportContentElement = document.getElementById('reportContentToDownload');
            const { jsPDF } = window.jspdf; // Access jspdf from the window object

            // Temporarily hide buttons for PDF generation to avoid capturing them
            const backButton = document.querySelector('.fixed-back-button');
            const actionButtons = document.querySelector('.action-buttons-container');
            if (backButton) backButton.style.display = 'none';
            if (actionButtons) actionButtons.style.display = 'none';


            html2canvas(reportContentElement, { 
                scale: 2, // Higher scale for better PDF quality
                useCORS: true, // If you have external images (though not in this simple version)
                logging: false // Suppress html2canvas logs in console
            }).then(canvas => {
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF({
                    orientation: 'p', // portrait
                    unit: 'mm', // millimeters
                    format: 'a4' // A4 size
                });

                const imgProps= pdf.getImageProperties(imgData);
                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
                
                let position = 0;
                let heightLeft = pdfHeight;

                pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, pdfHeight);
                heightLeft -= pdf.internal.pageSize.getHeight();

                while (heightLeft >= 0) {
                  position = heightLeft - pdfHeight; // Or position = -(pdfHeight - heightLeft);
                  pdf.addPage();
                  pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, pdfHeight);
                  heightLeft -= pdf.internal.pageSize.getHeight();
                }
                
                // Restore button visibility
                if (backButton) backButton.style.display = '';
                if (actionButtons) actionButtons.style.display = '';

                // Generate filename
                const now = new Date();
                const monthName = now.toLocaleString('default', { month: 'long' });
                const year = now.getFullYear();
                pdf.save(`Inventory_Report_${monthName}_${year}.pdf`);

            }).catch(error => {
                console.error("Error generating PDF:", error);
                // alert("Failed to generate PDF. Check console for details."); // Use a more user-friendly error display if needed
                 // Restore button visibility even on error
                if (backButton) backButton.style.display = '';
                if (actionButtons) actionButtons.style.display = '';
            });
        });

    </script>
<?php
// Close the main database connection at the very end of the script
if ($conn) {
    $conn->close();
}
?>
</body>
</html>
