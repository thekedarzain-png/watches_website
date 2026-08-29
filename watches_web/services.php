<?php include 'includes/header.php'; ?>

<section class="hero-section py-5">
    <div class="container py-5">
        <div class="row align-items-center gx-5">
            <div class="col-lg-7">
                <p class="text-uppercase small fw-semibold text-warning mb-3">Our Services</p>
                <h1 class="display-4 fw-bold mb-4">Premium support for every watch lover.</h1>
                <p class="lead text-white mb-4">Explore the services we offer to make your watch experience smooth, stylish, and memorable.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="contact.php" class="btn btn-warning btn-lg text-dark fw-semibold">Get in Touch</a>
                    <a href="index.php" class="btn btn-outline-light btn-lg">Back to Home</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-lg border-0 bg-white text-dark overflow-hidden">
                    <img src="<?php echo SITE_URL . '/assets/images/uploads/services.jpeg'; ?>" class="card-img-top" alt="Watch service illustration" style="height:420px; object-fit:cover;">
                    <div class="card-body p-4">
                        <h3 class="fw-bold mb-2">Trusted advice, reliable support.</h3>
                        <p class="text-muted mb-0">We make every watch purchase effortless with expert care and service excellence.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="text-center mb-5">
        <p class="text-uppercase small fw-semibold text-warning mb-2">What we provide</p>
        <h2 class="fw-bold">Watch services designed for modern collectors</h2>
        <p class="text-muted mx-auto" style="max-width: 680px;">From care and consultation to warranty support, our services are crafted to keep your watch collection looking and feeling exceptional.</p>
    </div>

    <div class="row g-4">
        <?php
        $services = getActiveServices();

        if (!empty($services)) {
            foreach ($services as $service) {
                echo '<div class="col-md-6 col-lg-4">';
                echo '<div class="card h-100 shadow-sm border-0">';
                echo '<div class="card-body d-flex flex-column">';
                echo '<div class="mb-3 text-warning fs-2"><i class="fa-solid fa-handshake"></i></div>';
                echo '<h5 class="fw-bold mb-3">' . htmlspecialchars($service['service_name']) . '</h5>';
                echo '<p class="text-muted mb-4">' . htmlspecialchars($service['description']) . '</p>';
                echo '<a href="contact.php" class="btn btn-warning mt-auto">Request Service</a>';
                echo '</div></div></div>';
            }
        } else {
            echo '<div class="col-12">';
            echo '<div class="alert alert-info">No services are available right now.</div>';
            echo '</div>';
        }
        ?>
    </div>
</section>

<section class="container py-5">
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-headset"></i></div>
                <h5 class="fw-bold">Concierge Support</h5>
                <p class="text-muted">Personalized help for choosing and servicing the perfect watch.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-shield-halved"></i></div>
                <h5 class="fw-bold">Warranty & Protection</h5>
                <p class="text-muted">Protection plans and support for long-lasting watch ownership.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm p-4">
                <div class="mb-3 text-warning fs-3"><i class="fa-solid fa-gem"></i></div>
                <h5 class="fw-bold">Premium Styling</h5>
                <p class="text-muted">Expert advice to match your timepiece with the right look.</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
