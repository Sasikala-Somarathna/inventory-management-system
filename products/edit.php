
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


// Step 3: Include database and header
include "../config/database.php";
include "../includes/header.php";


// Step 4: Get Product ID
$id = $_GET['id'] ?? '';


// Step 5: Validate Product ID
if (!ctype_digit((string)$id) || (int)$id <= 0) {

    echo "<div class='alert alert-danger'>
            Invalid product ID.
          </div>";

    include "../includes/footer.php";
    exit();
}

$id = (int)$id;


// Step 6: Retrieve Product Using Prepared Statement
$stmt = mysqli_prepare(
    $conn,
    "SELECT *
     FROM products
     WHERE product_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$product = mysqli_fetch_assoc($result);


// Step 7: Check Whether Product Exists
if (!$product) {

    echo "<div class='alert alert-warning'>
            Product not found. The requested product does not exist.
          </div>";

    echo "<a href='list.php' class='btn btn-primary'>
            Back to Products
          </a>";

    mysqli_stmt_close($stmt);

    include "../includes/footer.php";
    exit();
}

mysqli_stmt_close($stmt);

?>


<!-- Page Heading -->

<div class="mb-4">

    <h2>Edit Product</h2>

    <p class="text-muted">
        Update the product details below.
    </p>

</div>


<!-- Edit Product Form -->

<div class="card shadow-sm">

    <div class="card-body">

        <form action="update.php" method="POST">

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


            <!-- Product ID -->

            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$product['product_id']; ?>"
            >


            <!-- Product Name -->

            <div class="mb-3">

                <label class="form-label">
                    Product Name
                </label>

                <input
                    type="text"
                    name="product_name"
                    class="form-control"
                    maxlength="150"
                    value="<?= htmlspecialchars(
                        $product['product_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Category -->

            <div class="mb-3">

                <label class="form-label">
                    Category
                </label>

                <input
                    type="text"
                    name="category"
                    class="form-control"
                    maxlength="100"
                    value="<?= htmlspecialchars(
                        $product['category'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Price -->

            <div class="mb-3">

                <label class="form-label">
                    Price (Rs.)
                </label>

                <input
                    type="number"
                    step="0.01"
                    min="0.01"
                    name="price"
                    class="form-control"
                    value="<?= htmlspecialchars(
                        (string)$product['price'],
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Stock Quantity -->

            <div class="mb-3">

                <label class="form-label">
                    Stock Quantity
                </label>

                <input
                    type="number"
                    step="1"
                    min="0"
                    name="stock_quantity"
                    class="form-control"
                    value="<?= (int)$product['stock_quantity']; ?>"
                    required
                >

            </div>


            <!-- Buttons -->

            <button
                type="submit"
                class="btn btn-primary"
            >
                Update Product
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


<?php

// Step 8: Include footer
include "../includes/footer.php";

?>
