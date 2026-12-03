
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


// Step 4: Get customers
$result = mysqli_query(
    $conn,
    "SELECT *
     FROM customers
     ORDER BY customer_id DESC"
);


// Step 5: Check query result
if (!$result) {

    error_log("Customer list query failed: " . mysqli_error($conn));

    echo "<div class='alert alert-danger'>
            Unable to load customers. Please try again.
          </div>";

    include "../includes/footer.php";
    exit();
}

?>


<!-- Page Heading -->

<div class="d-flex justify-content-between align-items-center mb-3">

    <div>

        <h2>Customers</h2>

        <p class="text-muted mb-0">
            Manage customer information.
        </p>

    </div>

    <a href="add.php" class="btn btn-success">
        Add Customer
    </a>

</div>


<!-- Success Message -->

<?php if (isset($_GET['success'])) { ?>

    <div class="alert alert-success alert-dismissible fade show" role="alert">

        Customer added successfully!

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

<?php } ?>


<!-- Updated Message -->

<?php if (isset($_GET['updated'])) { ?>

    <div class="alert alert-primary alert-dismissible fade show" role="alert">

        Customer updated successfully!

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

<?php } ?>


<!-- Deleted Message -->

<?php if (isset($_GET['deleted'])) { ?>

    <div class="alert alert-danger alert-dismissible fade show" role="alert">

        Customer deleted successfully!

        <button
            type="button"
            class="btn-close"
            data-bs-dismiss="alert"
        ></button>

    </div>

<?php } ?>


<!-- Customers Table -->

<div class="table-responsive">

    <table class="table table-bordered table-striped align-middle">

        <thead class="table-dark">

            <tr>

                <th>ID</th>
                <th>Customer Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Action</th>

            </tr>

        </thead>


        <tbody>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>

            <tr>

                <!-- Customer ID -->

                <td>
                    <?= (int)$row['customer_id']; ?>
                </td>


                <!-- Customer Name -->

                <td>
                    <?= htmlspecialchars(
                        $row['customer_name'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>


                <!-- Email -->

                <td>
                    <?= htmlspecialchars(
                        $row['email'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>


                <!-- Phone -->

                <td>
                    <?= htmlspecialchars(
                        $row['phone'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>


                <!-- Action Buttons -->

                <td>

                    <!-- Edit Button -->

                    <a
                        href="edit.php?id=<?= (int)$row['customer_id']; ?>"
                        class="btn btn-warning btn-sm"
                    >
                        Edit
                    </a>


                    <!-- Delete Form with CSRF Protection -->

                    <form
                        action="delete.php"
                        method="POST"
                        style="display: inline;"
                        onsubmit="return confirm('Are you sure you want to delete this customer?');"
                    >

                        <input
                            type="hidden"
                            name="customer_id"
                            value="<?= (int)$row['customer_id']; ?>"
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


        <!-- No Customers Found -->

        <?php if (mysqli_num_rows($result) === 0) { ?>

            <tr>

                <td colspan="5" class="text-center text-muted">
                    No customers found.
                </td>

            </tr>

        <?php } ?>

        </tbody>

    </table>

</div>


<?php

// Step 6: Include footer
include "../includes/footer.php";

?>
