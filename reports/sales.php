
<?php

// Step 1: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 2: Include database connection
include "../config/database.php";


// Step 3: Initialize variables
$summary_stmt = null;
$orders_stmt = null;
$result = null;


try {

    // Step 4: Get total sales amount
    $summary_sql = "
        SELECT COALESCE(SUM(total_amount), 0) AS total_sales
        FROM orders
    ";

    $summary_stmt = mysqli_prepare(
        $conn,
        $summary_sql
    );

    mysqli_stmt_execute($summary_stmt);

    $summary_result = mysqli_stmt_get_result($summary_stmt);

    $summary = mysqli_fetch_assoc($summary_result);

    mysqli_free_result($summary_result);


    // Step 5: Get order details
    $sql = "
        SELECT
            o.order_id,
            c.customer_name,
            o.order_date,
            o.total_amount
        FROM orders o
        LEFT JOIN customers c
            ON o.customer_id = c.customer_id
        ORDER BY o.order_date DESC, o.order_id DESC
    ";

    $orders_stmt = mysqli_prepare(
        $conn,
        $sql
    );

    mysqli_stmt_execute($orders_stmt);

    $result = mysqli_stmt_get_result($orders_stmt);


} catch (Throwable $e) {

    error_log(
        "Sales report error: " . $e->getMessage()
    );

    http_response_code(500);

    exit("Unable to load sales report. Please try again later.");

}


// Step 6: Output escaping helper
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}


// Step 7: Include header
include "../includes/header.php";

?>

<div class="container mt-4">

    <h2>Sales Report</h2>

    <p>View customer orders and total sales information.</p>


    <!-- Total Sales Summary -->
    <div class="row mb-4">

        <div class="col-md-4">

            <div class="card text-white bg-success">

                <div class="card-body">

                    <h5>Total Sales</h5>

                    <h3>
                        Rs. <?= number_format(
                            (float)$summary['total_sales'],
                            2
                        ); ?>
                    </h3>

                </div>

            </div>

        </div>

    </div>


    <!-- Sales Table -->
    <div class="table-responsive">

        <table class="table table-bordered table-striped">

            <thead class="table-dark">

                <tr>
                    <th>Order ID</th>
                    <th>Customer Name</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                </tr>

            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result) > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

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
                                <strong>
                                    Rs. <?= number_format(
                                        (float)$row['total_amount'],
                                        2
                                    ); ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="4" class="text-center">
                            No sales records found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>


<?php

// Step 8: Free result and close statements
mysqli_free_result($result);

mysqli_stmt_close($summary_stmt);

mysqli_stmt_close($orders_stmt);


// Step 9: Include footer
include "../includes/footer.php";

?>
