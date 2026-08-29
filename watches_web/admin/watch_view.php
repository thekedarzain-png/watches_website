<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: watches.php');
    exit;
}

$watch = getWatchById($id);
if (!$watch) {
    header('Location: watches.php');
    exit;
}
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Watch Details</h2>
        <a href="watches.php" class="btn btn-outline-dark btn-sm">Back to Watches</a>
    </div>

    <div class="card shadow-sm p-4">
        <div class="row g-4">
            <div class="col-lg-4">
                <img src="../assets/images/uploads/<?php echo htmlspecialchars($watch['image_name'] ?? 'watch-placeholder.svg'); ?>" class="img-fluid rounded shadow" alt="<?php echo htmlspecialchars($watch['name']); ?>">
            </div>
            <div class="col-lg-8">
                <h3 class="fw-bold mb-3"><?php echo htmlspecialchars($watch['name']); ?></h3>
                <p class="mb-2"><strong>Brand:</strong> <?php echo htmlspecialchars($watch['brand']); ?></p>
                <p class="mb-2"><strong>Category:</strong> <?php echo htmlspecialchars($watch['category']); ?></p>
                <p class="mb-2"><strong>Price:</strong> $<?php echo number_format((float) $watch['price'], 2); ?></p>
                <p class="mb-2"><strong>Status:</strong> <?php echo htmlspecialchars($watch['status'] ?? ''); ?></p>
                <p class="mb-0"><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($watch['description'])); ?></p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
