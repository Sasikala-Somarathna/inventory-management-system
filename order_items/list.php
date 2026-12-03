
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Step 2: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];


// Step 3: Include database connection
include "../config/database.php";


// Step 4: Enable MySQLi exceptions
mysqli_report(
    MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT
);


// Step 5: Get Order Items
$result = null;
$query_error = false;

try {

    $sql = "SELECT
                order_items.order_item_id,
                order_items.order_id,
                products.product_name,
                order_items.quantity,
                order_items.unit_price

            FROM order_items

            LEFT JOIN products
            ON order_items.product_id = products.product_id

            ORDER BY order_items.order_item_id DESC";


    $result = mysqli_query($conn, $sql);


} catch (mysqli_sql_exception $e) {

    error_log(
        "Order Items list query failed: " . $e->getMessage()
    );

    $query_error = true;

}


// Step 6: Include header
include "../includes/header.php";

?>


<!-- Page Heading -->

<div class="d-flex justify-content-between align-items-center mb-3">

    <div>

        <h2>Order Items</h2>

        <p class="text-muted mb-0">
            Manage items included in customer orders.
        </p>

    </div>

    <a href="add.php" class="btn btn-success">
        + Add Order Item
    </a>

</div>


<!-- Database Error Message -->

<?php if ($query_error) { ?>

    <div class="alert alert-danger" role="alert">

        Unable to load order items. Please try again.

    </div>

<?php } ?>


<?php if (!$query_error) { ?>


    <!-- Success Message -->

    <?php if (isset($_GET['success'])) { ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            Order item added successfully!

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php } ?>


    <!-- Update Message -->

    <?php if (isset($_GET['updated'])) { ?>

        <div class="alert alert-success alert-dismissible fade show" role="alert">

            Order item updated successfully!

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php } ?>


    <!-- Delete Message -->

    <?php if (isset($_GET['deleted'])) { ?>

        <div class="alert alert-danger alert-dismissible fade show" role="alert">

            Order item deleted successfully!

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert">
            </button>

        </div>

    <?php } ?>


    <!-- Order Items Table -->

    <div class="table-responsive shadow-sm rounded">

        <table class="table table-bordered table-striped table-hover align-middle">

            <thead class="table-dark">

                <tr>

                    <th>ID</th>
                    <th>Order ID</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Item Total</th>
                    <th>Action</th>

                </tr>

            </thead>


            <tbody>

                <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <?php

                        // Step 7: Safely prepare database values

                        $order_item_id = (int)$row['order_item_id'];

                        $order_id = (int)$row['order_id'];

                        $product_name = htmlspecialchars(
                            $row['product_name'] ?? 'Product unavailable',
                            ENT_QUOTES,
                            'UTF-8'
                        );

                        $quantity = (int)$row['quantity'];

                        $unit_price = (float)$row['unit_price'];

                        $item_total = $quantity * $unit_price;

                        ?>


                        <tr>

                            <!-- Order Item ID -->

                            <td>
                                <?= $order_item_id; ?>
                            </td>


                            <!-- Order ID -->

                            <td>
                                <?= $order_id; ?>
                            </td>


                            <!-- Product Name -->

                            <td>
                                <?= $product_name; ?>
                            </td>


                            <!-- Quantity -->

                            <td>
                                <?= $quantity; ?>
                            </td>


                            <!-- Unit Price -->

                            <td>
                                Rs. <?= number_format($unit_price, 2); ?>
                            </td>


                            <!-- Item Total -->

                            <td>

                                <strong>
                                    Rs. <?= number_format($item_total, 2); ?>
                                </strong>

                            </td>


                            <!-- Action Buttons -->

                            <td>

                                <!-- Edit Button -->

                                <a
                                    href="edit.php?id=<?= $order_item_id; ?>"
                                    class="btn btn-primary btn-sm"
                                >
                                    Edit
                                </a>


                                <!-- Delete Form with CSRF Protection -->

                                <form
                                    action="delete.php"
                                    method="POST"
                                    style="display: inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this order item?');"
                                >

                                    <input
                                        type="hidden"
                                        name="order_item_id"
                                        value="<?= $order_item_id; ?>"
                                    >


                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= htmlspecialchars(
                                            $csrf_token,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ); ?>"
                                    >


                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="7" class="text-center text-muted p-4">

                            No order items found.

                        </td>

                    </tr>

                <?php } ?>

            </tbody>

        </table>

    </div>


<?php } ?>


<?php

// Step 8: Release query result
if ($result !== null) {
    mysqli_free_result($result);
}


// Step 9: Include footer
include "../includes/footer.php";

?>
