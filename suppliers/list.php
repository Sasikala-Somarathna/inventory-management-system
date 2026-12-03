
<?php
require_once '../config/database.php';
include '../includes/header.php';

$sql = "SELECT supplier_id, supplier_name, email, phone, created_at
        FROM suppliers
        ORDER BY supplier_id DESC";

$result = mysqli_query($conn, $sql);
?>

<div class="container mt-4">
    <h2>Supplier Management</h2>

    <a href="add.php" class="btn btn-primary mb-3">
        Add Supplier
    </a>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Supplier Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= htmlspecialchars($row['supplier_id']) ?></td>
                    <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                    <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['phone'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['created_at'] ?? '') ?></td>
                    <td>
                        <a href="edit.php?id=<?= (int)$row['supplier_id'] ?>"
                           class="btn btn-warning btn-sm">Edit</a>

                        <form action="delete.php" method="POST" class="d-inline">
                            <input type="hidden" name="supplier_id"
                                   value="<?= (int)$row['supplier_id'] ?>">
                            <input type="hidden" name="csrf_token"
                                   value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                            <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this supplier?')">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" class="text-center">No suppliers found.</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
