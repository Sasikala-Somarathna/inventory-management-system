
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

?>

<!-- Page Heading -->

<div class="mb-4">

    <h2>Add Product</h2>

    <p class="text-muted">
        Enter product details to add a new product.
    </p>

</div>


<!-- Add Product Form -->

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
                    name="stock_quantity"
                    class="form-control"
                    min="0"
                    step="1"
                    required
                >

            </div>


            <!-- Buttons -->

            <button
                type="submit"
                class="btn btn-primary"
            >
                Save Product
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

// Step 4: Include footer
include "../includes/footer.php";

?>
