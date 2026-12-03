
<?php

// Step 1: Enable MySQLi exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// Step 2: Include database connection
include "config/database.php";


// Step 3: Initialize variables
$summary = [];
$recent_orders_result = null;
$summary_stmt = null;
$recent_orders_stmt = null;


try {

    // Step 4: Get dashboard summary
    $summary_sql = "
        SELECT
            (SELECT COUNT(*) FROM products) AS total_products,
            (SELECT COUNT(*) FROM customers) AS total_customers,
            (SELECT COUNT(*) FROM suppliers) AS total_suppliers,
            (SELECT COUNT(*) FROM orders) AS total_orders,
            (SELECT COALESCE(SUM(total_amount), 0) FROM orders) AS total_sales,
            (SELECT COALESCE(SUM(stock_quantity), 0) FROM products) AS total_stock,
            (SELECT COALESCE(SUM(price * stock_quantity), 0) FROM products) AS inventory_value,
            (SELECT COUNT(*) FROM products WHERE stock_quantity <= 5) AS low_stock_count
    ";

    $summary_stmt = mysqli_prepare($conn, $summary_sql);

    mysqli_stmt_execute($summary_stmt);

    $summary_result = mysqli_stmt_get_result($summary_stmt);

    $summary = mysqli_fetch_assoc($summary_result);

    mysqli_free_result($summary_result);


    // Step 5: Get recent orders
    $recent_orders_sql = "
        SELECT
            o.order_id,
            c.customer_name,
            o.order_date,
            o.total_amount
        FROM orders o
        LEFT JOIN customers c
            ON o.customer_id = c.customer_id
        ORDER BY o.order_date DESC, o.order_id DESC
        LIMIT 5
    ";

    $recent_orders_stmt = mysqli_prepare($conn, $recent_orders_sql);

    mysqli_stmt_execute($recent_orders_stmt);

    $recent_orders_result = mysqli_stmt_get_result($recent_orders_stmt);


} catch (Throwable $e) {

    error_log(
        "Dashboard error: " . $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to load dashboard. Please try again later.");

}


// Step 6: Include header
include "includes/header.php";


// Step 7: Output escaping helper
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<div class="d-flex justify-content-between align-items-center mb-4">

    <h2 class="mb-0">Dashboard</h2>

    <span class="text-muted">
        Inventory Management System
    </span>

</div>


<!-- Main Summary Cards -->

<div class="row g-4">

    <!-- Products -->
    <div class="col-md-3">

        <a href="products/list.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Products</h5>

                    <h2 class="display-6 fw-bold my-3">
                        <?= number_format((int)$summary['total_products']); ?>
                    </h2>

                    <p class="text-muted mb-0">Manage Products</p>

                </div>
            </div>

        </a>

    </div>


    <!-- Customers -->
    <div class="col-md-3">

        <a href="customers/list.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Customers</h5>

                    <h2 class="display-6 fw-bold my-3">
                        <?= number_format((int)$summary['total_customers']); ?>
                    </h2>

                    <p class="text-muted mb-0">Manage Customers</p>

                </div>
            </div>

        </a>

    </div>


    <!-- Suppliers -->
    <div class="col-md-3">

        <a href="suppliers/list.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Suppliers</h5>

                    <h2 class="display-6 fw-bold my-3">
                        <?= number_format((int)$summary['total_suppliers']); ?>
                    </h2>

                    <p class="text-muted mb-0">Manage Suppliers</p>

                </div>
            </div>

        </a>

    </div>


    <!-- Orders -->
    <div class="col-md-3">

        <a href="orders/list.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Orders</h5>

                    <h2 class="display-6 fw-bold my-3">
                        <?= number_format((int)$summary['total_orders']); ?>
                    </h2>

                    <p class="text-muted mb-0">Manage Orders</p>

                </div>
            </div>

        </a>

    </div>

</div>


<!-- Financial and Stock Summary -->

<div class="row g-4 mt-1">

    <!-- Total Sales -->
    <div class="col-md-3">

        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">

                <h5>Total Sales</h5>

                <h4 class="fw-bold my-3">
                    Rs. <?= number_format((float)$summary['total_sales'], 2); ?>
                </h4>

                <p class="text-muted mb-0">Total Order Value</p>

            </div>
        </div>

    </div>


    <!-- Available Stock -->
    <div class="col-md-3">

        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">

                <h5>Available Stock</h5>

                <h2 class="fw-bold my-3">
                    <?= number_format((int)$summary['total_stock']); ?>
                </h2>

                <p class="text-muted mb-0">Total Product Quantity</p>

            </div>
        </div>

    </div>


    <!-- Inventory Value -->
    <div class="col-md-3">

        <div class="card shadow-sm h-100">
            <div class="card-body text-center p-4">

                <h5>Inventory Value</h5>

                <h4 class="fw-bold my-3">
                    Rs. <?= number_format((float)$summary['inventory_value'], 2); ?>
                </h4>

                <p class="text-muted mb-0">Current Stock Value</p>

            </div>
        </div>

    </div>


    <!-- Low Stock -->
    <div class="col-md-3">

        <a href="reports/index.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Low Stock Products</h5>

                    <h2 class="fw-bold my-3 text-danger">
                        <?= number_format((int)$summary['low_stock_count']); ?>
                    </h2>

                    <p class="text-muted mb-0">View Low Stock Report</p>

                </div>
            </div>

        </a>

    </div>

</div>


<!-- Order Items -->

<div class="row g-4 mt-1">

    <div class="col-md-4">

        <a href="order_items/list.php"
           class="text-decoration-none text-dark">

            <div class="card shadow-sm h-100">
                <div class="card-body text-center p-4">

                    <h5>Order Items</h5>

                    <h2 class="display-6 fw-bold my-3">View</h2>

                    <p class="text-muted mb-0">Manage Order Items</p>

                </div>
            </div>

        </a>

    </div>

</div>


<!-- Recent Orders -->

<div class="mt-5">

    <h4 class="mb-3">Recent Orders</h4>

    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead class="table-dark">
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($recent_orders_result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($recent_orders_result)): ?>

                        <tr>

                            <td>
                                <?= (int)$row['order_id']; ?>
                            </td>

                            <td>
                                <?= escapeOutput($row['customer_name'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?= escapeOutput($row['order_date'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                Rs. <?= number_format((float)$row['total_amount'], 2); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center">
                            No orders found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php

// Step 8: Free result and close statements
mysqli_free_result($recent_orders_result);

mysqli_stmt_close($summary_stmt);

mysqli_stmt_close($recent_orders_stmt);


// Step 9: Include footer
include "includes/footer.php";

?>
