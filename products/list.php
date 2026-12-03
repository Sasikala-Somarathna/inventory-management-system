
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


// Step 3: Include database
include "../config/database.php";


// Step 4: Validate search and filter values
$search = is_string($_GET['search'] ?? null)
    ? trim($_GET['search'])
    : '';

$category = is_string($_GET['category'] ?? null)
    ? trim($_GET['category'])
    : '';

$stock = is_string($_GET['stock'] ?? null)
    ? $_GET['stock']
    : '';


// Step 5: Validate stock filter
if (!in_array($stock, ['', 'low', 'available'], true)) {
    $stock = '';
}


// Step 6: Include header
include "../includes/header.php";


try {

    // Step 7: Get product categories
    $category_sql = "
        SELECT DISTINCT category
        FROM products
        WHERE category IS NOT NULL
        AND category != ''
        ORDER BY category
    ";

    $category_result = mysqli_query($conn, $category_sql);


    // Step 8: Optimized product query
    // Select only required columns instead of SELECT *

    $sql = "
        SELECT
            product_id,
            product_name,
            category,
            price,
            stock_quantity
        FROM products
        WHERE product_name LIKE ?
        AND (? = '' OR category = ?)
        AND (
            ? = ''
            OR (? = 'low' AND stock_quantity <= 5)
            OR (? = 'available' AND stock_quantity > 5)
        )
        ORDER BY product_id DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    // Step 9: Bind parameters
    $search_value = "%{$search}%";

    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $search_value,
        $category,
        $category,
        $stock,
        $stock,
        $stock
    );


    // Step 10: Execute query
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

} catch (mysqli_sql_exception $e) {

    error_log("Products list error: " . $e->getMessage());

    $page_error = "Unable to load products. Please try again.";

}

?>


<!-- Page Heading -->

<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h2 class="mb-1">
            Products
        </h2>

        <p class="text-muted mb-0">
            Manage your products and stock
        </p>

    </div>

    <a href="add.php" class="btn btn-success">
        + Add Product
    </a>

</div>


<!-- Error Message -->

<?php if (isset($page_error)) { ?>

    <div class="alert alert-danger" role="alert">

        <?= htmlspecialchars($page_error, ENT_QUOTES, 'UTF-8'); ?>

    </div>

<?php } else { ?>


<!-- Search and Filter Form -->

<form method="GET"
      class="card card-body shadow-sm mb-4">

    <div class="row g-2">

        <!-- Search -->

        <div class="col-md-4">

            <input
                type="text"
                name="search"
                class="form-control"
                placeholder="Search product..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
            >

        </div>


        <!-- Category -->

        <div class="col-md-3">

            <select name="category" class="form-select">

                <option value="">
                    All Categories
                </option>

                <?php while ($category_row = mysqli_fetch_assoc($category_result)) { ?>

                    <option
                        value="<?= htmlspecialchars($category_row['category'], ENT_QUOTES, 'UTF-8'); ?>"
                        <?= ($category === $category_row['category']) ? 'selected' : ''; ?>
                    >

                        <?= htmlspecialchars($category_row['category'], ENT_QUOTES, 'UTF-8'); ?>

                    </option>

                <?php } ?>

            </select>

        </div>


        <!-- Stock Filter -->

        <div class="col-md-3">

            <select name="stock" class="form-select">

                <option value="">
                    All Stock
                </option>

                <option
                    value="low"
                    <?= ($stock === 'low') ? 'selected' : ''; ?>
                >
                    Low Stock (≤ 5)
                </option>

                <option
                    value="available"
                    <?= ($stock === 'available') ? 'selected' : ''; ?>
                >
                    Available Stock (> 5)
                </option>

            </select>

        </div>


        <!-- Buttons -->

        <div class="col-md-2">

            <button type="submit" class="btn btn-primary">
                Search
            </button>

            <a href="list.php" class="btn btn-secondary">
                Clear
            </a>

        </div>

    </div>

</form>


<!-- Success Message -->

<?php if (isset($_GET['success'])) { ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        Product added successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>


<!-- Updated Message -->

<?php if (isset($_GET['updated'])) { ?>

    <div class="alert alert-primary alert-dismissible fade show"
         role="alert">

        Product updated successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>


<!-- Deleted Message -->

<?php if (isset($_GET['deleted'])) { ?>

    <div class="alert alert-danger alert-dismissible fade show"
         role="alert">

        Product deleted successfully!

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert">
        </button>

    </div>

<?php } ?>


<!-- Products Table -->

<div class="table-responsive shadow-sm rounded">

    <table class="table table-bordered table-striped align-middle">

        <thead class="table-dark text-center">

            <tr>

                <th>ID</th>
                <th>Product Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Action</th>

            </tr>

        </thead>


        <tbody>

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($row = mysqli_fetch_assoc($result)) { ?>

                    <tr>

                        <!-- Product ID -->

                        <td class="text-center">
                            <?= (int)$row['product_id']; ?>
                        </td>


                        <!-- Product Name -->

                        <td>
                            <?= htmlspecialchars(
                                $row['product_name'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </td>


                        <!-- Category -->

                        <td>
                            <?= htmlspecialchars(
                                $row['category'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </td>


                        <!-- Price -->

                        <td>
                            Rs. <?= number_format(
                                (float)$row['price'],
                                2
                            ); ?>
                        </td>


                        <!-- Stock -->

                        <td class="text-center">

                            <?php if ((int)$row['stock_quantity'] <= 5) { ?>

                                <span class="badge bg-danger">

                                    Low Stock:
                                    <?= (int)$row['stock_quantity']; ?>

                                </span>

                            <?php } else { ?>

                                <span class="badge bg-success">

                                    Stock:
                                    <?= (int)$row['stock_quantity']; ?>

                                </span>

                            <?php } ?>

                        </td>


                        <!-- Action Buttons -->

                        <td class="text-center">

                            <!-- Edit -->

                            <a
                                href="edit.php?id=<?= (int)$row['product_id']; ?>"
                                class="btn btn-warning btn-sm me-1"
                            >
                                Edit
                            </a>


                            <!-- Delete with CSRF -->

                            <form
                                action="delete.php"
                                method="POST"
                                style="display: inline;"
                                onsubmit="return confirm('Are you sure you want to delete this product?');"
                            >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int)$row['product_id']; ?>"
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

                <!-- No Products Found -->

                <tr>

                    <td colspan="6"
                        class="text-center text-muted">

                        No products found.

                    </td>

                </tr>

            <?php } ?>

        </tbody>

    </table>

</div>

<?php } ?>


<?php

// Step 11: Close statement
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}


// Step 12: Include footer
include "../includes/footer.php";

?>
