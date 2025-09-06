<?php
// ecommerce_dashboard.php
// Make sure you have a database connection file at this path
include '../config/db.php'; 

// --- (1) FETCH STATISTICS CARDS DATA ---

// Total Revenue
$total_revenue = 0;
// We'll consider all orders as contributing to revenue. 
// You might want to add a WHERE clause like "WHERE order_status = 'Completed'"
$revenue_result = $conn->query("SELECT SUM(total_amount) as total FROM orders");
if ($revenue_result) {
    $total_revenue = $revenue_result->fetch_assoc()['total'] ?? 0;
}

// Total Items Sold
$total_items_sold = 0;
$items_sold_result = $conn->query("SELECT SUM(quantity) as total FROM order_items");
if ($items_sold_result) {
    $total_items_sold = $items_sold_result->fetch_assoc()['total'] ?? 0;
}

// Total Orders
$total_orders = 0;
$orders_result = $conn->query("SELECT COUNT(order_id) as total FROM orders");
if ($orders_result) {
    $total_orders = $orders_result->fetch_assoc()['total'] ?? 0;
}

// Total Products
$total_products = 0;
$products_result = $conn->query("SELECT COUNT(product_id) as total FROM products");
if ($products_result) {
    $total_products = $products_result->fetch_assoc()['total'] ?? 0;
}

// Total Categories
$total_categories = 0;
$categories_result = $conn->query("SELECT COUNT(category_id) as total FROM categories");
if ($categories_result) {
    $total_categories = $categories_result->fetch_assoc()['total'] ?? 0;
}


// --- (2) FETCH CHART DATA ---

// A. Monthly Sales (Bar Chart)
$monthly_sales_data = array_fill(0, 12, 0);
$current_year = date('Y');
$monthly_sql = "SELECT MONTH(order_date) as month, SUM(total_amount) as total FROM orders WHERE YEAR(order_date) = ? GROUP BY MONTH(order_date)";
$stmt_monthly = $conn->prepare($monthly_sql);
if ($stmt_monthly) {
    $stmt_monthly->bind_param("i", $current_year);
    $stmt_monthly->execute();
    $monthly_result = $stmt_monthly->get_result();
    if ($monthly_result) {
        while($row = $monthly_result->fetch_assoc()){
            $monthly_sales_data[$row['month'] - 1] = round($row['total']);
        }
    }
    $stmt_monthly->close();
}

// B. Payment Method Distribution (Doughnut Chart)
$payment_method_labels = [];
$payment_method_data = [];
$payment_mode_sql = "SELECT payment_method, SUM(total_amount) as total FROM orders GROUP BY payment_method";
$payment_mode_result = $conn->query($payment_mode_sql);
if ($payment_mode_result) {
    while($row = $payment_mode_result->fetch_assoc()){
        $payment_method_labels[] = ucfirst($row['payment_method']); // e.g., 'Cash', 'Online'
        $payment_method_data[] = $row['total'] ?? 0;
    }
}


// C. Top Selling Products (Horizontal Bar Chart)
$top_products_labels = [];
$top_products_data = [];
// This query finds the top 5 products by the total quantity sold
$top_products_sql = "SELECT product_name, SUM(quantity) as total_sold FROM order_items GROUP BY product_name ORDER BY total_sold DESC LIMIT 5";
$top_products_result = $conn->query($top_products_sql);
if ($top_products_result) {
    while($row = $top_products_result->fetch_assoc()){
        $top_products_labels[] = $row['product_name'];
        $top_products_data[] = $row['total_sold'];
    }
}


// --- (3) FETCH RECENT ACTIVITY ---
$recent_orders_sql = "
    SELECT customer_name, total_amount, order_date 
    FROM orders 
    ORDER BY order_id DESC 
    LIMIT 5
";
$recent_orders_result = $conn->query($recent_orders_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-commerce Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f7f8fc; }
        .stat-card {
            background: white;
            border-radius: 1.5rem;
            padding: 2rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.07), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-8px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        .chart-card { background: white; border-radius: 1.5rem; padding: 2rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.07); }
    </style>
</head>
<body class="p-4 md:p-6">

    <div class="container mx-auto">
        <div data-aos="fade-down" class="mb-8">
            <h1 class="text-4xl font-extrabold tracking-tight text-gray-800">GenF. Dashboard</h1>
            <p class="mt-2 text-lg text-gray-500">Welcome back! Here's your business overview.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6 mb-8">
            <div class="stat-card border-l-8 border-green-500" data-aos="fade-up" data-aos-delay="100">
                <i class="fas fa-wallet fa-3x absolute -right-2 -bottom-2 text-green-500 opacity-70"></i>
                <p class="text-sm font-medium text-gray-500">Total Revenue</p>
                <p class="text-4xl font-bold text-gray-900 mt-1">₹<?php echo number_format($total_revenue, 0); ?></p>
            </div>
            <div class="stat-card border-l-8 border-cyan-500" data-aos="fade-up" data-aos-delay="200">
                <i class="fas fa-box-open fa-3x absolute -right-2 -bottom-2 text-cyan-500 opacity-70"></i>
                <p class="text-sm font-medium text-gray-500">Total Items Sold</p>
                <p class="text-4xl font-bold text-gray-900 mt-1"><?php echo number_format($total_items_sold); ?></p>
            </div>
            <div class="stat-card border-l-8 border-blue-500" data-aos="fade-up" data-aos-delay="300">
                <i class="fas fa-shopping-cart fa-3x absolute -right-2 -bottom-2 text-blue-500 opacity-70"></i>
                <p class="text-sm font-medium text-gray-500">Total Orders</p>
                <p class="text-4xl font-bold text-gray-900 mt-1"><?php echo $total_orders; ?></p>
            </div>
            <div class="stat-card border-l-8 border-purple-500" data-aos="fade-up" data-aos-delay="400">
                <i class="fas fa-tag fa-3x absolute -right-2 -bottom-2 text-purple-500 opacity-70"></i>
                <p class="text-sm font-medium text-gray-500">Total Products</p>
                <p class="text-4xl font-bold text-gray-900 mt-1"><?php echo $total_products; ?></p>
            </div>
            <div class="stat-card border-l-8 border-orange-500" data-aos="fade-up" data-aos-delay="500">
                <i class="fas fa-sitemap fa-3x absolute -right-2 -bottom-2 text-orange-500 opacity-70"></i>
                <p class="text-sm font-medium text-gray-500">Total Categories</p>
                <p class="text-4xl font-bold text-gray-900 mt-1"><?php echo $total_categories; ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 mb-8">
            <div class="lg:col-span-3 chart-card" data-aos="fade-right">
                <h3 class="text-xl font-semibold text-gray-700 mb-4">Monthly Sales (<?php echo $current_year; ?>)</h3>
                <div class="h-96"><canvas id="monthlySalesChart"></canvas></div>
            </div>
            <div class="lg:col-span-2 space-y-6">
                <div class="chart-card h-60" data-aos="fade-left">
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Payment Methods</h3>
                    <div class="h-40"><canvas id="paymentMethodChart"></canvas></div>
                </div>
                 <div class="chart-card" data-aos="fade-left" data-aos-delay="100">
                    <h3 class="text-xl font-semibold text-gray-700 mb-4">Top Selling Products</h3>
                    <div class="h-64"><canvas id="topProductsChart"></canvas></div>
                </div>
            </div>
        </div>
        
        <div class="chart-card" data-aos="fade-up">
            <h3 class="text-xl font-semibold text-gray-700 mb-4">Recent Orders</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <tbody class="divide-y divide-gray-200">
                        <?php if ($recent_orders_result && $recent_orders_result->num_rows > 0): ?>
                            <?php while($row = $recent_orders_result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="py-4 px-2"><div class="p-3 rounded-full bg-blue-100"><i class="fas fa-receipt text-blue-600"></i></div></td>
                                    <td class="py-4 px-2"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($row['customer_name']); ?></p></td>
                                    <td class="py-4 px-2"><p class="text-sm text-gray-500">placed an order.</p></td>
                                    <td class="py-4 px-2 text-right"><p class="font-bold text-gray-800">₹<?php echo number_format($row['total_amount'], 0); ?></p></td>
                                    <td class="py-4 px-2 text-right"><p class="text-sm text-gray-500"><?php echo date("d M, Y", strtotime($row['order_date'])); ?></p></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center text-gray-500 py-8">No recent orders found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 800, once: true });

        const formatCurrency = (value) => `₹${parseInt(value).toLocaleString('en-IN')}`;
        const formatK = (value) => `₹${(value / 1000).toFixed(1)}k`;

        // 1. Monthly Sales Bar Chart
        const monthlyCtx = document.getElementById('monthlySalesChart').getContext('2d');
        const salesGradient = monthlyCtx.createLinearGradient(0, 0, 0, 400);
        salesGradient.addColorStop(0, 'rgba(79, 70, 229, 0.8)');
        salesGradient.addColorStop(1, 'rgba(129, 140, 248, 0.5)');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Sales',
                    data: <?php echo json_encode($monthly_sales_data); ?>,
                    backgroundColor: salesGradient,
                    borderColor: 'rgba(79, 70, 229, 1)',
                    borderWidth: 2, borderRadius: 8, borderSkipped: false,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, ticks: { callback: formatK } }, x: { grid: { display: false } } },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ` Sales: ${formatCurrency(c.parsed.y)}` } } }
            }
        });

        // 2. Payment Method Doughnut Chart
        const paymentCtx = document.getElementById('paymentMethodChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($payment_method_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($payment_method_data); ?>,
                    backgroundColor: ['#10B981', '#3B82F6', '#F97316', '#8B5CF6', '#EF4444'],
                    borderColor: '#ffffff',
                    borderWidth: 4,
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                cutout: '70%',
                plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ` ${c.label}: ${formatCurrency(c.parsed)}` } } }
            }
        });

        // 3. Top Products Horizontal Bar Chart
        const productsCtx = document.getElementById('topProductsChart').getContext('2d');
        const productsGradient = productsCtx.createLinearGradient(0, 0, 500, 0);
        productsGradient.addColorStop(0, 'rgba(249, 115, 22, 0.5)');
        productsGradient.addColorStop(1, 'rgba(251, 146, 60, 0.8)');
        new Chart(productsCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($top_products_labels); ?>,
                datasets: [{
                    label: 'Units Sold',
                    data: <?php echo json_encode($top_products_data); ?>,
                    backgroundColor: productsGradient,
                    borderColor: 'rgba(249, 115, 22, 1)',
                    borderWidth: 2,
                    borderRadius: 8,
                }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                scales: { y: { grid: { display: false } }, x: { ticks: { callback: value => value } } }, // Plain number for units
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ` Sold: ${c.parsed.x} units` } } }
            }
        });
    </script>
</body>
</html>