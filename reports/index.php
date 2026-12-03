
<?php

// Step 1: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 2: Include database connection
include "../config/database.php";


// Step 3: Initialize variables
$summary_stmt = null;
$inventory_stmt = null;
$low_stock_stmt = null;

$result = null;
$low_stock_result = null;


try {

    // Step 4: Get inventory summary
    $summary_sql = "
        SELECT
            COUNT(*) AS total_products,
            COALESCE(SUM(stock_quantity), 0) AS total_stock,
            COALESCE(SUM(price * stock_quantity), 0) AS total_inventory_value
        FROM products
    ";

    $summary_stmt = mysqli_prepare(
        $conn,
        $summary_sql
    );

    mysqli_stmt_execute($summary_stmt);

    $summary_result = mysqli_stmt_get_result($summary_stmt);

    $summary = mysqli_fetch_assoc($summary_result);

    mysqli_free_result($summary_result);


    // Step 5: Get inventory stock report
    $sql = "
        SELECT
            p.product_id,
            p.product_name,
            p.category,
            s.supplier_name,
            p.price,
            p.stock_quantity,
            (p.price * p.stock_quantity) AS stock_value
        FROM products p
        LEFT JOIN suppliers s
            ON p.supplier_id = s.supplier_id
        ORDER BY p.product_id ASC
    ";

    $inventory_stmt = mysqli_prepare(
        $conn,
        $sql
    );

    mysqli_stmt_execute($inventory_stmt);

    $result = mysqli_stmt_get_result($inventory_stmt);


    // Step 6: Get low stock products
    $low_stock_sql = "
        SELECT
            product_id,
            product_name,
            category,
            stock_quantity
        FROM products
        WHERE stock_quantity <= ?
        ORDER BY stock_quantity ASC
    ";

    $threshold = 5;

    $low_stock_stmt = mysqli_prepare(
        $conn,
        $low_stock_sql
    );

    mysqli_stmt_bind_param(
        $low_stock_stmt,
        "i",
        $threshold
    );

    mysqli_stmt_execute($low_stock_stmt);

    $low_stock_result = mysqli_stmt_get_result($low_stock_stmt);


} catch (Throwable $e) {

    error_log(
        "Inventory report error: " . $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to load inventory report. Please try again later.");

}


// Step 7: Output escaping helper
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}


// Step 8: Include header
include "../includes/header.php";

?>

<div class="container mt-4">

    <h2>Inventory Stock Report</h2>

    <p>View current product stock and inventory value.</p>


    <!-- Summary Cards -->
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5>Total Products</h5>

                    <h3>
                        <?= number_format((int)$summary['total_products']); ?>
                    </h3>
                </div>
            </div>
        </div>


        <div class="col-md-4 mb-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5>Total Available Stock</h5>

                    <h3>
                        <?= number_format((int)$summary['total_stock']); ?>
                    </h3>
                </div>
            </div>
        </div>


        <div class="col-md-4 mb-3">
            <div class="card text-white bg-dark">
                <div class="card-body">
                    <h5>Total Inventory Value</h5>

                    <h3>
                        Rs. <?= number_format(
                            (float)$summary['total_inventory_value'],
                            2
                        ); ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>


    <!-- Inventory Stock Table -->
    <h4 class="mb-3">All Products</h4>

    <div class="table-responsive mb-5">

        <table class="table table-bordered table-striped">

            <thead class="table-dark">
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Supplier</th>
                    <th>Unit Price</th>
                    <th>Available Stock</th>
                    <th>Stock Value</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <tr>

                            <td>
                                <?= (int)$row['product_id']; ?>
                            </td>

                            <td>
                                <?= escapeOutput($row['product_name']); ?>
                            </td>

                            <td>
                                <?= escapeOutput($row['category'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?= escapeOutput($row['supplier_name'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                Rs. <?= number_format((float)$row['price'], 2); ?>
                            </td>

                            <td>
                                <?= (int)$row['stock_quantity']; ?>
                            </td>

                            <td>
                                <strong>
                                    Rs. <?= number_format(
                                        (float)$row['stock_value'],
                                        2
                                    ); ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center">
                            No products found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- Low Stock Report -->
    <h4 class="mb-3 text-danger">Low Stock Report</h4>

    <p>
        Products with available stock of
        <strong><?= (int)$threshold; ?> units or less.</strong>
    </p>

    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead class="table-danger">
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Available Stock</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($low_stock_result) > 0): ?>

                    <?php while ($low_row = mysqli_fetch_assoc($low_stock_result)): ?>

                        <tr>

                            <td>
                                <?= (int)$low_row['product_id']; ?>
                            </td>

                            <td>
                                <?= escapeOutput($low_row['product_name']); ?>
                            </td>

                            <td>
                                <?= escapeOutput($low_row['category'] ?? 'N/A'); ?>
                            </td>

                            <td>
                                <?= (int)$low_row['stock_quantity']; ?>
                            </td>

                            <td>
                                <span class="badge bg-danger">
                                    Low Stock
                                </span>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="text-center">
                            No low stock products found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php

// Step 9: Free results
mysqli_free_result($result);

mysqli_free_result($low_stock_result);


// Step 10: Close prepared statements
mysqli_stmt_close($summary_stmt);

mysqli_stmt_close($inventory_stmt);

mysqli_stmt_close($low_stock_stmt);


// Step 11: Include footer
include "../includes/footer.php";

?>
