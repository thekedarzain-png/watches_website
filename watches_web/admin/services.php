<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
        if ($id) {
            deleteService($id);
        }
    }
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$totalServices = countServices();
$totalPages = max(1, (int) ceil($totalServices / $perPage));
$page = min($page, $totalPages);
$services = getServicesPage($page, $perPage);
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Services</h2>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-dark btn-sm">Dashboard</a>
            <a href="service_add.php" class="btn btn-warning text-dark btn-sm">Add Service</a>
        </div>
    </div>

    <div class="card shadow-sm p-4">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $service) : ?>
                        <tr>
                            <td><?php echo (int) $service['id']; ?></td>
                            <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                            <td><?php echo htmlspecialchars($service['description']); ?></td>
                            <td><?php echo htmlspecialchars($service['status']); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="service_view.php?id=<?php echo (int) $service['id']; ?>" class="btn btn-outline-primary">View</a>
                                    <a href="service_edit.php?id=<?php echo (int) $service['id']; ?>" class="btn btn-outline-secondary">Edit</a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this service?')">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="delete_id" value="<?php echo (int) $service['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <nav class="mt-4" aria-label="Service pagination">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="services.php?page=<?php echo max(1, $page - 1); ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="services.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="services.php?page=<?php echo min($totalPages, $page + 1); ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
