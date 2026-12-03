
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


// Step 5: Initialize query results
$orders = null;
$products = null;
$query_error = false;


try {

    // Get available orders
    $orders = mysqli_query(
        $conn,
        "SELECT order_id
         FROM orders
         ORDER BY order_id DESC"
    );


    // Get available products
    $products = mysqli_query(
        $conn,
        "SELECT product_id, product_name, price
         FROM products
         ORDER BY product_name ASC"
    );


} catch (mysqli_sql_exception $e) {

    error_log(
        "Order Item Add Form query failed: " . $e->getMessage()
    );

    $query_error = true;

}


// Step 6: Include header
include "../includes/header.php";

?>


<!-- Page Heading -->

<div class="d-flex justify-content-between align-items-center mb-3">

    <div>

        <h2>Add Order Item</h2>

        <p class="text-muted mb-0">
            Add a product to an existing customer order.
        </p>

    </div>

    <a href="list.php" class="btn btn-secondary">
        Back to Order Items
    </a>

</div>


<?php if ($query_error) { ?>

    <!-- Database Error Message -->

    <div class="alert alert-danger" role="alert">

        Unable to load orders and products. Please try again.

    </div>

<?php } else { ?>


    <!-- Add Order Item Form -->

    <div class="card shadow-sm">

        <div class="card-body">

            <form action="insert.php" method="POST">


                <!-- CSRF Token -->

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(
                        $csrf_token,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                >


                <!-- Order Selection -->

                <div class="mb-3">

                    <label for="order_id" class="form-label">
                        Order
                    </label>

                    <select
                        name="order_id"
                        id="order_id"
                        class="form-control"
                        required
                    >

                        <option value="">
                            -- Select Order --
                        </option>


                        <?php while ($order = mysqli_fetch_assoc($orders)) { ?>

                            <?php
                            $order_id = (int)$order['order_id'];
                            ?>

                            <option value="<?= $order_id; ?>">

                                Order #<?= $order_id; ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <!-- Product Selection -->

                <div class="mb-3">

                    <label for="product" class="form-label">
                        Product
                    </label>

                    <select
                        name="product_id"
                        id="product"
                        class="form-control"
                        required
                    >

                        <option value="">
                            -- Select Product --
                        </option>


                        <?php while ($product = mysqli_fetch_assoc($products)) { ?>

                            <?php

                            $product_id = (int)$product['product_id'];

                            $product_name = htmlspecialchars(
                                $product['product_name'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            );

                            $product_price = number_format(
                                (float)$product['price'],
                                2,
                                '.',
                                ''
                            );

                            ?>


                            <option
                                value="<?= $product_id; ?>"
                                data-price="<?= $product_price; ?>"
                            >

                                <?= $product_name; ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>


                <!-- Quantity -->

                <div class="mb-3">

                    <label for="quantity" class="form-label">
                        Quantity
                    </label>

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        class="form-control"
                        min="1"
                        step="1"
                        required
                    >

                </div>


                <!-- Unit Price -->

                <div class="mb-3">

                    <label for="unit_price" class="form-label">
                        Unit Price
                    </label>

                    <input
                        type="number"
                        name="unit_price"
                        id="unit_price"
                        class="form-control"
                        step="0.01"
                        min="0.01"
                        readonly
                        required
                    >

                </div>


                <!-- Item Total -->

                <div class="mb-3">

                    <label for="item_total" class="form-label">
                        Item Total
                    </label>

                    <input
                        type="number"
                        id="item_total"
                        class="form-control"
                        step="0.01"
                        min="0"
                        readonly
                    >

                </div>


                <!-- Buttons -->

                <button
                    type="submit"
                    class="btn btn-primary"
                >

                    Save Order Item

                </button>


                <a
                    href="list.php"
                    class="btn btn-secondary"
                >

                    Cancel

                </a>


            </form>

        </div>

    </div>


<?php } ?>


<?php

// Step 7: Release query results
if ($orders !== null) {
    mysqli_free_result($orders);
}

if ($products !== null) {
    mysqli_free_result($products);
}


// Step 8: Include footer
include "../includes/footer.php";

?>


<!-- JavaScript: Automatic Item Total Calculation -->

<script>

    const product = document.getElementById("product");

    const quantity = document.getElementById("quantity");

    const unitprice = document.getElementById("unit_price");

    const itemTotal = document.getElementById("item_total");


    // Calculate price when product changes

    product.addEventListener("change", function () {

        const selectedOption =
            product.options[product.selectedIndex];

        const price =
            selectedOption.getAttribute("data-price");

        unitprice.value = price || "";

        calculateTotal();

    });


    // Calculate total when quantity changes

    quantity.addEventListener("input", function () {

        calculateTotal();

    });


    // Calculate Item Total

    function calculateTotal() {

        const price =
            parseFloat(unitprice.value) || 0;

        const qty =
            parseInt(quantity.value, 10) || 0;


        if (price > 0 && qty > 0) {

            itemTotal.value =
                (price * qty).toFixed(2);

        } else {

            itemTotal.value = "";

        }

    }

</script>
