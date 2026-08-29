<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: services.php');
    exit;
}

$service = getServiceById($id);
if (!$service) {
    header('Location: services.php');
    exit;
}
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Service Details</h2>
        <a href="services.php" class="btn btn-outline-dark btn-sm">Back to Services</a>
    </div>

    <div class="card shadow-sm p-4">
        <div class="row g-4">
            <div class="col-lg-4">
                <img src="../assets/images/uploads/<?php echo htmlspecialchars($service['image'] ?? 'service-placeholder.svg'); ?>" class="img-fluid rounded shadow" alt="<?php echo htmlspecialchars($service['service_name']); ?>">
            </div>
            <div class="col-lg-8">
                <h3 class="fw-bold mb-3"><?php echo htmlspecialchars($service['service_name']); ?></h3>
                <p class="mb-2"><strong>Status:</strong> <?php echo htmlspecialchars($service['status']); ?></p>
                <p class="mb-0"><strong>Description:</strong> <?php echo nl2br(htmlspecialchars($service['description'])); ?></p>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
