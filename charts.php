<?php
// Include database connection
$conn = new mysqli("localhost", "root", "", "iot_ims");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Query to get data for Most Used Item Categories (Monthly) - Bar Chart
$query_bar = "
    SELECT c.categoryName AS category_name, SUM(t.Quantity) AS total_issued
    FROM Transactions t
    JOIN items i ON t.ItemID = i.ItemID
    JOIN categories c ON i.categoryID = c.categoryID
    WHERE MONTH(t.Transactiondate) = MONTH(CURRENT_DATE())
    AND YEAR(t.Transactiondate) = YEAR(CURRENT_DATE())
    GROUP BY c.categoryName
";

// Query to get data for Item Category Distribution - Pie Chart
$query_pie = "SELECT c.categoryName AS category_name, SUM(i.Quantity) AS total_stock
FROM items i
JOIN categories c ON i.categoryID = c.categoryID
GROUP BY c.categoryName";

// Fetch the data for Bar Chart
$result_bar = mysqli_query($conn, $query_bar);
$categories = [];
$quantities = [];
while ($row = mysqli_fetch_assoc($result_bar)){
    $categories[] = $row['category_name'];
    $quantities[] = $row['total_issued'];
}

// Fetch the data for Pie Chart
$result_pie = mysqli_query($conn, $query_pie);
$pie_labels = [];
$pie_values = [];
while ($row = mysqli_fetch_assoc($result_pie)) {
    $pie_labels[] = $row['category_name'];
    $pie_values[] = $row['total_stock'];
}
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="charts-container">
    <!-- Monthly Item Usage Bar Chart -->
    <div class="dashboard-widget">
        <h3>Monthly Item Usage</h3>
        <div class="chart-container">
            <canvas id="barChart"></canvas>
        </div>
    </div>

    <!-- Item Category Stock Distribution Pie Chart -->
    <div class="dashboard-widget">
        <h3>Stock Distribution</h3>
        <div class="chart-container">
            <canvas id="pieChart"></canvas>
        </div>
    </div>
</div>

<script>
    // Bar Chart for Most Used Item Categories
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($categories); ?>,
            datasets: [{
                label: 'Items Issued',
                data: <?php echo json_encode($quantities); ?>,
                backgroundColor: 'rgba(75, 192, 192, 0.6)',
                borderColor: 'rgba(75, 192, 192, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Items',
                        color: 'black' // Set Y-axis title color to white
                    },
                    ticks: {
                        color: 'rgba(0,0,0,0.8)' // Set Y-axis tick color to white
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.2)' // Optional: Make grid lines lighter
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Category',
                        color: 'black' // Set X-axis title color to white
                    },
                    ticks: {
                        color: 'black' // Set X-axis tick color to white
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.8)' // Optional: Make grid lines lighter
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                title: {
                    display: false
                }
            }
        }
    });

    // Pie Chart for Item Category Distribution
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($pie_labels); ?>,
            datasets: [{
                label: 'Stock Quantity',
                data: <?php echo json_encode($pie_values); ?>,
                backgroundColor: [
                    'rgba(255, 99, 132, 0.7)',
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(255, 206, 86, 0.7)',
                    'rgba(75, 192, 192, 0.7)',
                    'rgba(153, 102, 255, 0.7)',
                    'rgba(255, 159, 64, 0.7)'
                ],
                borderColor: 'rgba(255, 255, 255, 1)',
                borderWidth: 1,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: 'black' // Set legend label color to white
                    }
                },
                title: {
                    display: false
                }
            }
        }
    });
</script>

<style>
    /* Container for the charts */
    .charts-container {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        justify-content: space-between;
    }

    /* Each widget's styling */
    .dashboard-widget {
        background-color: #fcfefd;
        border: 2px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        padding: 15px;
        flex: 1;
        min-width: 350px; /* Adjust width */
        margin-bottom: 20px;
    }

    .dashboard-widget h3 {
        margin: 0;
        padding: 10px 0;
        color: #000;
        font-size: 1.3em;
        text-align: center;
    }

    .chart-container {
        position: relative;
        width: 100%;
        height: 300px;
    }

    /* Canvas adjustments for responsive layout */
    .chart-container canvas {
        width: 100% !important;
        height: auto !important;
        display: block;
    }

    /* Responsive adjustments for small screen sizes */
    @media (max-width: 768px) {
        .charts-container {
            flex-direction: column;
            align-items: center;
        }

        .dashboard-widget {
            width: 100%;
            min-width: auto;
            margin-bottom: 20px;
        }
    }
       /* Responsive adjustments for small screen sizes */
    @media (max-width: 768px) {
        .charts-container {
            /* Revert to a row direction for side-by-side on larger small screens */
            flex-direction: row;
            align-items: flex-start; /* Align items to the top */
            flex-wrap: wrap; /* Allow wrapping */
            justify-content: center; /* Center the charts if there's extra space */
        }

        .dashboard-widget {
            /* Make each widget take roughly half the width on small screens */
            flex: 1 1 calc(50% - 10px); /* Two per row with a gap of 20px (10px on each side) */
            max-width: calc(50% - 10px); /* Ensure they don't get too wide */
            min-width: auto; /* Remove the fixed min-width for small screens */
            margin-bottom: 20px;
            box-sizing: border-box; /* Important for width calculation */
        }
    }

    /* Optional: Stack on even smaller screens */
    @media (max-width: 480px) {
        .dashboard-widget {
            flex: 1 1 100%; /* Make them full width on very small screens */
            max-width: 100%;
        }
    
</style>
