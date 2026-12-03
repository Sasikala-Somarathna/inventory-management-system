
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


// Step 4: Get Supplier ID
$id = $_GET['id'] ?? '';


// Step 5: Validate Supplier ID
if (!is_string($id) || !ctype_digit($id) || (int)$id <= 0) {

    http_response_code(400);

    echo "<div class='container mt-3'>
            <div class='alert alert-danger'>
                Invalid supplier ID.
            </div>
            <a href='list.php' class='btn btn-primary'>
                Back to Suppliers
            </a>
          </div>";

    include "../includes/footer.php";
    exit();
}

$id = (int)$id;


// Step 6: Retrieve Supplier Using Prepared Statement
$stmt = mysqli_prepare(
    $conn,
    "SELECT supplier_id, supplier_name, email, phone
     FROM suppliers
     WHERE supplier_id = ?"
);


if (!$stmt) {

    error_log(
        "Supplier retrieval preparation failed: " . mysqli_error($conn)
    );

    http_response_code(500);

    echo "<div class='container mt-3'>
            <div class='alert alert-danger'>
                Unable to retrieve supplier details. Please try again.
            </div>
            <a href='list.php' class='btn btn-primary'>
                Back to Suppliers
            </a>
          </div>";

    include "../includes/footer.php";
    exit();
}


mysqli_stmt_bind_param($stmt, "i", $id);


if (!mysqli_stmt_execute($stmt)) {

    error_log(
        "Supplier retrieval failed: " . mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);

    http_response_code(500);

    echo "<div class='container mt-3'>
            <div class='alert alert-danger'>
                Unable to retrieve supplier details. Please try again.
            </div>
            <a href='list.php' class='btn btn-primary'>
                Back to Suppliers
            </a>
          </div>";

    include "../includes/footer.php";
    exit();
}


$result = mysqli_stmt_get_result($stmt);

$supplier = mysqli_fetch_assoc($result);


// Step 7: Check Whether Supplier Exists
if (!$supplier) {

    http_response_code(404);

    echo "<div class='container mt-3'>
            <div class='alert alert-warning'>
                Supplier not found. The requested supplier does not exist.
            </div>
            <a href='list.php' class='btn btn-primary'>
                Back to Suppliers
            </a>
          </div>";

    mysqli_stmt_close($stmt);

    include "../includes/footer.php";
    exit();
}

mysqli_stmt_close($stmt);

?>


<!-- Page Heading -->

<div class="mb-4">

    <h2>Edit Supplier</h2>

    <p class="text-muted">
        Update the supplier information below.
    </p>

</div>


<!-- Edit Supplier Form -->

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


            <!-- Supplier ID -->

            <input
                type="hidden"
                name="supplier_id"
                value="<?= (int)$supplier['supplier_id']; ?>"
            >


            <!-- Supplier Name -->

            <div class="mb-3">

                <label class="form-label">
                    Supplier Name
                </label>

                <input
                    type="text"
                    name="supplier_name"
                    class="form-control"
                    maxlength="100"
                    value="<?= htmlspecialchars(
                        $supplier['supplier_name'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Email -->

            <div class="mb-3">

                <label class="form-label">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    maxlength="150"
                    value="<?= htmlspecialchars(
                        $supplier['email'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Phone -->

            <div class="mb-3">

                <label class="form-label">
                    Phone
                </label>

                <input
                    type="tel"
                    name="phone"
                    class="form-control"
                    maxlength="20"
                    value="<?= htmlspecialchars(
                        $supplier['phone'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>"
                    required
                >

            </div>


            <!-- Buttons -->

            <button
                type="submit"
                class="btn btn-primary"
            >
                Update Supplier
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
