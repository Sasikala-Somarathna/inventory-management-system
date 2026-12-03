
<?php

// Step 1: Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Step 2: Enable MySQLi exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Step 3: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_token'];

// Step 4: Include database and header
include "../config/database.php";
include "../includes/header.php";

// Step 5: Initialize orders result
$result = null;
$error_message = "";

// Step 6: Retrieve orders
try {

    $sql = "SELECT
                orders.order_id,
                orders.customer_id,
                orders.order_date,
                orders.total_amount,
                customers.customer_name
            FROM orders
            LEFT JOIN customers
            ON orders.customer_id = customers.customer_id
            ORDER BY orders.order_id DESC";

    $result = mysqli_query($conn, $sql);

} catch (Throwable $e) {

    error_log("Orders list error: " . $e->getMessage());

    $error_message = "Unable to load orders. Please try again.";

}

// Step 7: Prepare safe output helper
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<div class="d-flex justify-content-between align-items-center mb-3">

    <h2>Orders</h2>

    <a href="add.php" class="btn btn-success">
        Add Order
    </a>

</div>

<?php if (isset($_GET['success'])) { ?>

    <div class="alert alert-success alert-dismissible fade show">

        Order added successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>

<?php if (isset($_GET['updated'])) { ?>

    <div class="alert alert-primary alert-dismissible fade show">

        Order updated successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>

<?php if (isset($_GET['deleted'])) { ?>

    <div class="alert alert-danger alert-dismissible fade show">

        Order deleted successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>

<?php if ($error_message !== '') { ?>

    <div class="alert alert-danger">
        <?= escapeOutput($error_message); ?>
    </div>

<?php } else { ?>

    <div class="table-responsive">

        <table class="table table-bordered table-striped align-middle">

            <thead class="table-dark">

                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Action</th>
                </tr>

            </thead>

            <tbody>

                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                        <?php

                        $order_id = (int)$row['order_id'];

                        $customer_name = $row['customer_name'] ?? 'N/A';

                        $order_date = $row['order_date'] ?? '';

                        $total_amount = (float)($row['total_amount'] ?? 0);

                        ?>

                        <tr>

                            <td>
                                <?= $order_id; ?>
                            </td>

                            <td>
                                <?= escapeOutput($customer_name); ?>
                            </td>

                            <td>
                                <?= escapeOutput($order_date); ?>
                            </td>

                            <td>
                                Rs. <?= number_format($total_amount, 2); ?>
                            </td>

                            <td>

                                <!-- Edit button -->
                                <a href="edit.php?id=<?= $order_id; ?>"
                                   class="btn btn-warning btn-sm">

                                    Edit

                                </a>

                                <!-- Delete form using POST -->
                                <form action="delete.php"
                                      method="POST"
                                      style="display:inline;"
                                      onsubmit="return confirm('Are you sure you want to delete this order?');">

                                    <input type="hidden"
                                           name="order_id"
                                           value="<?= $order_id; ?>">

                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= escapeOutput($csrf_token); ?>">

                                    <button type="submit"
                                            class="btn btn-danger btn-sm">

                                        Delete

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="5" class="text-center">

                            No orders found.

                        </td>

                    </tr>

                <?php } ?>

            </tbody>

        </table>

    </div>

<?php

    mysqli_free_result($result);

}

?>

<?php

// Step 8: Include footer
include "../includes/footer.php";

?>
