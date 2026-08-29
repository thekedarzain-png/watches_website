<?php include 'includes/header.php'; ?>

<?php
$category = trim($_GET['category'] ?? '');
$search = trim($_GET['search'] ?? '');
$sort = trim($_GET['sort'] ?? '');
$validCategories = ['Cheapest', 'Midrange', 'Premium'];
$selectedCategory = in_array($category, $validCategories, true) ? $category : '';
$pageTitle = $selectedCategory ? $selectedCategory . ' Watches' : 'All Watches';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 9;
$watches = getFilteredWatchesPage($selectedCategory, $search, $sort, $page, $perPage);
$resultCount = countFilteredWatches($selectedCategory, $search);
$totalPages = (int) ceil($resultCount / $perPage);
$queryBase = http_build_query(array_filter(['category' => $selectedCategory, 'search' => $search], function ($value) {
    return $value !== '';
}));
$sortBase = 'watches.php' . ($queryBase ? '?' . $queryBase . '&' : '?');
$pageBase = 'watches.php' . ($queryBase ? '?' . $queryBase . '&' : '?');
?>

<section class="hero-section py-5">
    <div class="container py-5">
        <div class="row align-items-center gx-5">
            <div class="col-lg-7">
                <p class="text-uppercase small fw-semibold text-warning mb-3">Watch Collection</p>
                <h1 class="display-4 fw-bold mb-4"><?php echo htmlspecialchars($pageTitle); ?></h1>
                <p class="lead text-white mb-4">Browse our curated watches by category or explore the full collection.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="watches.php" class="btn <?php echo $selectedCategory === '' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-light'; ?> btn-lg">All Watches</a>
                    <a href="watches.php?category=Cheapest" class="btn <?php echo $selectedCategory === 'Cheapest' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-light'; ?> btn-lg">Cheapest</a>
                    <a href="watches.php?category=Midrange" class="btn <?php echo $selectedCategory === 'Midrange' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-light'; ?> btn-lg">Midrange</a>
                    <a href="watches.php?category=Premium" class="btn <?php echo $selectedCategory === 'Premium' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-light'; ?> btn-lg">Premium</a>
                </div>
                <form action="watches.php" method="get" class="mt-4">
                    <input type="hidden" name="category" value="<?php echo htmlspecialchars($selectedCategory); ?>">
                    <div class="input-group input-group-lg rounded-pill overflow-hidden shadow-sm bg-white">
                        <span class="input-group-text bg-white border-0"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="search" name="search" class="form-control border-0" placeholder="Search watches by name, brand, or feature" value="<?php echo htmlspecialchars($search); ?>" aria-label="Search watches">
                        <button class="btn btn-warning text-dark fw-semibold px-4" type="submit">Search</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-lg border-0 bg-white text-dark overflow-hidden">
                    <img src="<?php echo SITE_URL . '/assets/images/uploads/images (1).jpeg'; ?>" class="card-img-top" alt="Watch collection" style="height:420px; object-fit:cover;">
                    <div class="card-body p-4">
                        <h3 class="fw-bold mb-2">Find your next watch</h3>
                        <p class="text-muted mb-0">Use the categories above to narrow down your ideal timepiece.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <p class="text-uppercase small fw-semibold text-warning mb-2">Search results</p>
            <h2 class="fw-bold mb-1"><?php echo $pageTitle; ?></h2>
            <p class="text-muted mb-0"><?php echo $resultCount; ?> watch<?php echo $resultCount === 1 ? '' : 'es'; ?> found<?php echo $selectedCategory ? ' in ' . htmlspecialchars($selectedCategory) : ''; ?>.</p>
        </div>
        <div class="btn-group" role="group" aria-label="Sort watches">
            <a href="<?php echo $sortBase . 'sort='; ?>" class="btn btn-outline-dark<?php echo $sort === '' ? ' active' : ''; ?>">Default</a>
            <a href="<?php echo $sortBase . 'sort=price_asc'; ?>" class="btn btn-outline-dark<?php echo $sort === 'price_asc' ? ' active' : ''; ?>">Price low → high</a>
            <a href="<?php echo $sortBase . 'sort=price_desc'; ?>" class="btn btn-outline-dark<?php echo $sort === 'price_desc' ? ' active' : ''; ?>">Price high → low</a>
        </div>
    </div>
    <?php if (empty($watches)) : ?>
        <div class="alert alert-info">No watches found for this category.</div>
    <?php else : ?>
        <div class="row g-4">
            <?php foreach ($watches as $watch) : ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="card h-100 shadow-sm border-0">
                        <img src="<?php echo SITE_URL . '/assets/images/uploads/' . htmlspecialchars($watch['image_name'] ?? 'watch-placeholder.svg', ENT_QUOTES, 'UTF-8'); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($watch['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-warning text-dark mb-3"><?php echo htmlspecialchars($watch['category'] ?? 'Watch'); ?></span>
                            <h5 class="card-title fw-bold"><?php echo htmlspecialchars($watch['name'] ?? ''); ?></h5>
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($watch['brand'] ?? ''); ?></p>
                            <p class="fw-bold text-primary mb-4">$<?php echo number_format((float) ($watch['price'] ?? 0), 2); ?></p>
                            <p class="card-text text-muted mb-4"><?php echo htmlspecialchars(mb_substr($watch['description'] ?? '', 0, 80), ENT_QUOTES, 'UTF-8'); ?><?php echo mb_strlen($watch['description'] ?? '') > 80 ? '…' : ''; ?></p>
                            <a href="contact.php" class="btn btn-outline-dark mt-auto">Request Info</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1) : ?>
            <nav aria-label="Watch list pagination" class="mt-5">
                <ul class="pagination justify-content-center">
                    <li class="page-item<?php echo $page <= 1 ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $pageBase . 'page=' . max(1, $page - 1) . '&sort=' . urlencode($sort); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++) : ?>
                        <li class="page-item<?php echo $i === $page ? ' active' : ''; ?>">
                            <a class="page-link" href="<?php echo $pageBase . 'page=' . $i . '&sort=' . urlencode($sort); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?php echo $page >= $totalPages ? ' disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo $pageBase . 'page=' . min($totalPages, $page + 1) . '&sort=' . urlencode($sort); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php include 'includes/footer.php'; ?>
