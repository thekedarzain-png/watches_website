<?php
require_once '../includes/init.php';
requireAdminLogin();

include '../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);
        if ($id) {
            deleteWatch($id);
        }
    }
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$totalWatches = countWatches();
$totalPages = max(1, (int) ceil($totalWatches / $perPage));
$page = min($page, $totalPages);
$watches = getWatchesPage($page, $perPage);
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Watches</h2>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-outline-dark btn-sm">Dashboard</a>
            <a href="watch_add.php" class="btn btn-warning text-dark btn-sm">Add Watch</a>
        </div>
    </div>

    <div class="card shadow-sm p-4 mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Watch Name</label>
                <input type="text" id="search-name" class="form-control" placeholder="Search name">
            </div>
            <div class="col-md-3">
                <label class="form-label">Brand</label>
                <input type="text" id="search-brand" class="form-control" placeholder="Search brand">
            </div>
            <div class="col-md-2">
                <label class="form-label">Category</label>
                <select id="search-category" class="form-select">
                    <option value="">All</option>
                    <option value="Cheapest">Cheapest</option>
                    <option value="Midrange">Midrange</option>
                    <option value="Premium">Premium</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Min Price</label>
                <input type="number" step="0.01" id="search-min-price" class="form-control" placeholder="0.00">
            </div>
            <div class="col-md-2">
                <label class="form-label">Max Price</label>
                <input type="number" step="0.01" id="search-max-price" class="form-control" placeholder="0.00">
            </div>
        </div>

        <div class="row g-3 align-items-center mt-3">
            <div class="col-md-6">
                <p class="mb-0">Search results: <strong id="watch-search-count"><?php echo count($watches); ?></strong></p>
            </div>
            <div class="col-md-6 text-md-end">
                <button id="watch-search-clear" class="btn btn-outline-secondary btn-sm">Clear Filters</button>
            </div>
        </div>
    </div>

    <div class="card shadow-sm p-4">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="watch-search-results">
                    <?php foreach ($watches as $watch) : ?>
                        <tr>
                            <td><?php echo (int) $watch['id']; ?></td>
                            <td><?php echo htmlspecialchars($watch['name'] ?? $watch['watch_name'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($watch['brand'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($watch['category'] ?? ''); ?></td>
                            <td>$<?php echo number_format((float) ($watch['price'] ?? 0), 2); ?></td>
                            <td><?php echo htmlspecialchars($watch['status'] ?? 'active'); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="watch_view.php?id=<?php echo (int) $watch['id']; ?>" class="btn btn-outline-primary">View</a>
                                    <a href="watch_edit.php?id=<?php echo (int) $watch['id']; ?>" class="btn btn-outline-secondary">Edit</a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this watch?')">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="delete_id" value="<?php echo (int) $watch['id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <nav class="mt-4" aria-label="Watch pagination">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="watches.php?page=<?php echo max(1, $page - 1); ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="watches.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="watches.php?page=<?php echo min($totalPages, $page + 1); ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
