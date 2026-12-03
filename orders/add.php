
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


// Step 5: Initialize variables
$customers = null;
$error_message = "";


// Step 6: Retrieve customers
try {

    $customers = mysqli_query(
        $conn,
        "SELECT customer_id, customer_name
         FROM customers
         ORDER BY customer_name ASC"
    );

} catch (Throwable $e) {

    error_log("Add order customer query error: " . $e->getMessage());

    $error_message = "Unable to load customers. Please try again.";

}


// Step 7: Output escaping function
function escapeOutput($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );

}

?>

<h2>Add Order</h2>


<?php if ($error_message !== '') { ?>

    <div class="alert alert-danger">

        <?= escapeOutput($error_message); ?>

    </div>

<?php } else { ?>


    <?php if (mysqli_num_rows($customers) > 0) { ?>

        <form action="insert.php" method="POST">


            <!-- CSRF Token -->
            <input type="hidden"
                   name="csrf_token"
                   value="<?= escapeOutput($csrf_token); ?>">


            <!-- Customer -->
            <div class="mb-3">

                <label for="customer_id" class="form-label">
                    Customer
                </label>

                <select name="customer_id"
                        id="customer_id"
                        class="form-control"
                        required>

                    <option value="">
                        -- Select Customer --
                    </option>


                    <?php while ($customer = mysqli_fetch_assoc($customers)) { ?>

                        <option value="<?= (int)$customer['customer_id']; ?>">

                            <?= escapeOutput($customer['customer_name']); ?>

                        </option>

                    <?php } ?>

                </select>

            </div>


            <!-- Order Date -->
            <div class="mb-3">

                <label for="order_date" class="form-label">
                    Order Date
                </label>

                <input type="date"
                       name="order_date"
                       id="order_date"
                       class="form-control"
                       required>

            </div>


            <!-- Total Amount Information -->
            <div class="alert alert-info">

                Order total will be calculated automatically
                when order items are added.

            </div>


            <!-- Submit Button -->
            <button type="submit"
                    class="btn btn-primary">

                Save Order

            </button>


            <a href="list.php"
               class="btn btn-secondary">

                Cancel

            </a>

        </form>


    <?php } else { ?>

        <div class="alert alert-warning">

            No customers available. Please add a customer first.

        </div>

        <a href="../customers/add.php"
           class="btn btn-success">

            Add Customer

        </a>

    <?php } ?>


<?php

    mysqli_free_result($customers);

}

?>


<?php

// Step 8: Include footer
include "../includes/footer.php";

?>
