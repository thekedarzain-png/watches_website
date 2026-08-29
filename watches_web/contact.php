<?php
require_once 'includes/init.php';

$errors = [];
$successMessage = '';
$formData = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'subject' => '',
    'message' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['name'] = trim($_POST['name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone'] = trim($_POST['phone'] ?? '');
    $formData['subject'] = trim($_POST['subject'] ?? '');
    $formData['message'] = trim($_POST['message'] ?? '');

    if (mb_strlen($formData['name']) < 2) {
        $errors['name'] = 'Please enter your name.';
    }

    if (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $formData['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }

    if (mb_strlen($formData['subject']) < 3) {
        $errors['subject'] = 'Please enter a subject.';
    }

    if (mb_strlen($formData['message']) < 10) {
        $errors['message'] = 'Please enter a message with at least 10 characters.';
    }

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Security token mismatch. Please refresh the page and try again.';
    }

    if (empty($errors)) {
        $saved = saveContactMessage($formData);
        if ($saved) {
            $successMessage = 'Thank you! Your message has been sent successfully.';
            $formData = array_fill_keys(array_keys($formData), '');
        } else {
            $errors['general'] = 'We could not save your message right now. Please try again later.';
        }
    }
}

include 'includes/header.php';
?>

<section class="hero-section py-5">
    <div class="container py-5">
        <div class="row align-items-center gx-5">
            <div class="col-lg-7">
                <p class="text-uppercase small fw-semibold text-warning mb-3">Contact Us</p>
                <h1 class="display-4 fw-bold mb-4">We’re here to help with your next watch choice.</h1>
                <p class="lead text-white mb-4">Whether you’re looking for a new timepiece, support, or expert advice, our team is ready to assist.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="index.php" class="btn btn-outline-light btn-lg">Back to Home</a>
                    <a href="services.php" class="btn btn-warning btn-lg text-dark fw-semibold">Browse Services</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card shadow-lg border-0 bg-white text-dark overflow-hidden">
                    <img src="<?php echo SITE_URL . '/assets/images/uploads/contact.jpeg'; ?>" class="card-img-top" alt="Contact support" style="height:420px; object-fit:cover;">
                    <div class="card-body p-4">
                        <h3 class="fw-bold mb-2">Need watch advice?</h3>
                        <p class="text-muted mb-0">Send us a message and we’ll respond quickly to help you find the perfect wristwear.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5 contact-page">
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 p-4 mb-4 bg-white rounded-4">
                <h4 class="fw-bold mb-4">Contact Details</h4>
                <div class="d-flex align-items-start mb-3 gap-3">
                    <div class="icon-wrapper text-warning mt-1"><i class="fa-solid fa-location-dot fa-lg"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Visit Our Store</h6>
                        <p class="text-muted mb-0">123 Watch Street, New York, USA</p>
                    </div>
                </div>
                <div class="d-flex align-items-start mb-3 gap-3">
                    <div class="icon-wrapper text-warning mt-1"><i class="fa-solid fa-phone fa-lg"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Call Us</h6>
                        <p class="text-muted mb-0">+1 555 123 4567</p>
                    </div>
                </div>
                <div class="d-flex align-items-start mb-3 gap-3">
                    <div class="icon-wrapper text-warning mt-1"><i class="fa-solid fa-envelope fa-lg"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Email</h6>
                        <p class="text-muted mb-0">info@watchstore.com</p>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3">
                    <div class="icon-wrapper text-warning mt-1"><i class="fa-solid fa-clock fa-lg"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1">Hours</h6>
                        <p class="text-muted mb-0">Mon - Sat: 9:00 AM to 7:00 PM</p>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0 p-0 overflow-hidden">
                <iframe
                    src="https://www.google.com/maps?q=New%20York%20Watch%20Store&output=embed"
                    class="w-100"
                    height="320"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Store location map"
                ></iframe>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-lg border-0 contact-form-card overflow-hidden rounded-4">
                <div class="row g-0">
                    <div class="col-md-5 d-none d-md-flex align-items-center bg-dark text-white p-5">
                        <div>
                            <p class="text-uppercase small fw-semibold text-warning mb-3">Contact Support</p>
                            <h4 class="fw-bold mb-3">Let’s talk about your next watch.</h4>
                            <p class="text-light opacity-85 mb-4">Our team is ready to help you choose the perfect timepiece, answer questions, and guide your purchase.</p>
                            <div class="d-flex align-items-center gap-3 py-2">
                                <div class="icon-wrapper bg-warning text-dark"><i class="fa-solid fa-headset fa-lg"></i></div>
                                <span class="text-light">Expert support, fast replies</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="card-body p-5">
                            <?php if (!empty($successMessage)) : ?>
                                <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                            <?php endif; ?>

                            <?php if (!empty($errors['general'])) : ?>
                                <div class="alert alert-danger"><?php echo htmlspecialchars($errors['general']); ?></div>
                            <?php endif; ?>

                            <form method="post" novalidate>
                                <?php echo csrfField(); ?>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input id="contactName" type="text" name="name" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['name']); ?>" placeholder="Your Name" required>
                                            <label for="contactName">Name</label>
                                            <?php if (isset($errors['name'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['name']); ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input id="contactEmail" type="email" name="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['email']); ?>" placeholder="name@example.com" required>
                                            <label for="contactEmail">Email</label>
                                            <?php if (isset($errors['email'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['email']); ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input id="contactPhone" type="text" name="phone" class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['phone']); ?>" placeholder="+1 555 123 4567" required>
                                            <label for="contactPhone">Phone</label>
                                            <?php if (isset($errors['phone'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['phone']); ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-floating">
                                            <input id="contactSubject" type="text" name="subject" class="form-control <?php echo isset($errors['subject']) ? 'is-invalid' : ''; ?>" value="<?php echo htmlspecialchars($formData['subject']); ?>" placeholder="Subject" required>
                                            <label for="contactSubject">Subject</label>
                                            <?php if (isset($errors['subject'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['subject']); ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-floating">
                                            <textarea id="contactMessage" name="message" rows="6" class="form-control <?php echo isset($errors['message']) ? 'is-invalid' : ''; ?>" placeholder="Leave your message here" required><?php echo htmlspecialchars($formData['message']); ?></textarea>
                                            <label for="contactMessage">Message</label>
                                            <?php if (isset($errors['message'])) : ?><div class="invalid-feedback"><?php echo htmlspecialchars($errors['message']); ?></div><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-warning text-dark fw-semibold btn-lg w-100">Send Message</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
