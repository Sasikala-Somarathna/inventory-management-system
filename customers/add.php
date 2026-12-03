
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

    <h2>Add Customer</h2>

    <p class="text-muted">
        Enter customer details to add a new customer.
    </p>

</div>


<!-- Add Customer Form -->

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


            <!-- Customer Name -->

            <div class="mb-3">

                <label class="form-label">
                    Customer Name
                </label>

                <input
                    type="text"
                    name="customer_name"
                    class="form-control"
                    maxlength="100"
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
                    required
                >

            </div>


            <!-- Buttons -->

            <button
                type="submit"
                class="btn btn-primary"
            >
                Save Customer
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
