<?php include 'includes/header.php'; ?>

<?php
$allWatches = getAllWatches();
$featuredWatch = $allWatches[0] ?? null;
$featuredWatches = $allWatches;
$categoryCards = [
    ['name' => 'Cheapest', 'title' => 'Everyday Value', 'description' => 'Stylish, affordable watches built for daily wear.', 'icon' => 'fa-tags'],
    ['name' => 'Midrange', 'title' => 'Balanced Luxury', 'description' => 'Quality timepieces with modern style and performance.', 'icon' => 'fa-gem'],
    ['name' => 'Premium', 'title' => 'Statement Craft', 'description' => 'Luxury watches designed for the most memorable moments.', 'icon' => 'fa-crown']
];
?>

<section class="hero-section py-5">
    <div class="container py-5">
        <div class="row align-items-center gx-5">
            <div class="col-lg-6">
                <p class="text-uppercase small fw-semibold text-warning mb-3">Luxury Watch Store</p>
                <h1 class="display-4 fw-bold mb-4">Timeless watches crafted for every moment.</h1>
                <p class="lead text-white mb-4">Discover curated collections, premium service, and modern styling across affordable, midrange, and premium watches.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#watch-list" class="btn btn-warning btn-lg text-dark fw-semibold">Explore Collections</a>
                    <a href="about.php" class="btn btn-outline-light btn-lg">Learn More</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-lg border-0 bg-white text-dark overflow-hidden">
                    <img src="assets/images/uploads/images (1).jpeg" class="card-img-top" alt="Featured watch" style="height:400px; object-fit:cover;">
                        <span class="badge bg-warning text-dark mb-3">Featured Collection</span>
                        <h3 class="fw-bold mb-2">Born to Impress</h3>
                        <p class="text-muted mb-3">Timeless precision with modern finish, designed to stand out at every occasion.</p>
                        <div class="d-flex flex-wrap gap-3 align-items-center">
                            <a href="services.php" class="btn btn-outline-dark">Browse Now</a>
                            <div class="text-end">
                                <p class="mb-0 text-muted">Starting at</p>
                                <p class="fw-bold fs-4 mb-0">$120</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4 gap-3">
        <div>
            <p class="text-uppercase small fw-semibold text-warning mb-2">Shop by Category</p>
            <h2 class="fw-bold mb-0">Find the watch that fits your style</h2>
        </div>
        <a href="watches.php" class="btn btn-outline-dark">View Full Collection</a>
    </div>

    <div class="row g-4">
        <?php foreach ($categoryCards as $card) : ?>
            <div class="col-md-4">
                <div class="card h-100 category-card border-0 shadow-sm p-4 text-center">
                    <div class="icon-wrapper mb-3 mx-auto text-warning"><i class="fa-solid <?php echo $card['icon']; ?> fa-2x"></i></div>
                    <h5 class="fw-bold mb-2"><?php echo htmlspecialchars($card['title']); ?></h5>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($card['description']); ?></p>
                    <a href="watches.php?category=<?php echo urlencode($card['name']); ?>" class="btn btn-outline-dark btn-sm">Explore <?php echo htmlspecialchars($card['name']); ?></a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($featuredWatch) : ?>
<section id="watch-list" class="container py-5 bg-white rounded-4 shadow-sm">
    <div class="row align-items-center g-5">
        <div class="col-lg-7">
            <img src="<?php echo SITE_URL . '/assets/images/uploads/' . htmlspecialchars($featuredWatch['image_name'] ?? 'watch-placeholder.svg', ENT_QUOTES, 'UTF-8'); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($featuredWatch['name'] ?? 'Featured Watch', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="col-lg-5">
            <p class="text-uppercase small fw-semibold text-warning mb-3">Featured Watch</p>
            <h2 class="fw-bold mb-3"><?php echo htmlspecialchars($featuredWatch['name'] ?? 'Featured Watch'); ?></h2>
            <p class="text-muted mb-4"><?php echo htmlspecialchars($featuredWatch['description'] ?? 'A premium watch designed for elegance and lasting performance.', ENT_QUOTES, 'UTF-8'); ?></p>
            <ul class="list-unstyled text-muted mb-4">
                <li class="mb-2"><strong>Brand:</strong> <?php echo htmlspecialchars($featuredWatch['brand'] ?? '-'); ?></li>
                <li class="mb-2"><strong>Category:</strong> <?php echo htmlspecialchars($featuredWatch['category'] ?? '-'); ?></li>
                <li class="mb-2"><strong>Price:</strong> $<?php echo number_format((float) ($featuredWatch['price'] ?? 0), 2); ?></li>
            </ul>
            <a href="contact.php" class="btn btn-warning btn-lg text-dark fw-semibold">Enquire Today</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="container py-5">
    <div class="text-center mb-5">
        <p class="text-uppercase small fw-semibold text-warning mb-2">Featured Picks</p>
        <h2 class="fw-bold mb-3">Popular Watches</h2>
        <p class="text-muted mx-auto" style="max-width: 680px;">Explore a curated selection of the best watches across each collection, selected for style, value, and craftsmanship.</p>
    </div>

    <div class="row g-4">
        <?php if (empty($featuredWatches)) : ?>
            <div class="col-12">
                <div class="alert alert-info">No featured watches available yet.</div>
            </div>
        <?php else : ?>
            <?php foreach ($featuredWatches as $watch) : ?>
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
        <?php endif; ?>
    </div>
</section>

<section class="container py-5">
    <h2 class="fw-bold mb-4">Why Choose Us</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-star"></i></div>
                <h5 class="fw-bold">Curated Selection</h5>
                <p class="text-muted">We showcase watches sourced from trusted brands with lasting value and style.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-headset"></i></div>
                <h5 class="fw-bold">Personal Service</h5>
                <p class="text-muted">Our team is ready to help you choose the perfect watch and answer all your questions.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-lock"></i></div>
                <h5 class="fw-bold">Trusted Experience</h5>
                <p class="text-muted">Enjoy a confident shopping experience backed by quality and reliable support.</p>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="bg-dark text-white rounded p-5 text-center">
        <h2 class="fw-bold mb-3">Ready to upgrade your wristwear?</h2>
        <p class="lead mb-4">Browse our collections and let us help you find the watch that matches your lifestyle.</p>
        <a href="contact.php" class="btn btn-warning btn-lg text-dark fw-semibold">Contact Us</a>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
