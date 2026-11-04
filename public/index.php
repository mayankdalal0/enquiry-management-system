<?php

session_start();

require_once __DIR__ . '/../config/recaptcha.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$successMessage = $_SESSION['success_message'] ?? '';

unset($_SESSION['success_message']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Enquiry Form</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <script
        src="https://www.google.com/recaptcha/api.js"
        async
        defer
    ></script>

</head>

<body class="bg-light">
<?php if (!empty($successMessage)): ?>

    <div class="alert alert-success alert-dismissible fade show"
         role="alert">

        <strong>Success!</strong>
        <?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?>

        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Close">
        </button>

    </div>

<?php endif; ?>
    <div class="container py-5">

        <div class="row justify-content-center">

            <div class="col-md-7 col-lg-6">

                <div class="card shadow-sm">

                    <div class="card-body p-4">

                        <h2 class="text-center mb-4">
                            Submit Your Enquiry
                        </h2>

                        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>

                            <div class="alert alert-success">
                                Your enquiry has been submitted successfully!
                            </div>

                        <?php endif; ?>

                        <form
                            action="submit-enquiry.php"
                            method="POST"
                        >

                            <!-- CSRF Token -->

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    $_SESSION['csrf_token'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                            <!-- Honeypot field -->

                            <div
                                style="position:absolute; left:-10000px;"
                                aria-hidden="true"
                            >
                                <label for="website">
                                    Leave this field empty
                                </label>

                                <input
                                    type="text"
                                    name="website"
                                    id="website"
                                    tabindex="-1"
                                    autocomplete="off"
                                >
                            </div>

                            <!-- Name -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Full Name
                                </label>

                                <input
                                    type="text"
                                    name="name"
                                    class="form-control"
                                    maxlength="100"
                                    required
                                >

                            </div>

                            <!-- Email -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Email Address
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
                                    Phone Number
                                </label>

                                <input
                                    type="tel"
                                    name="phone"
                                    class="form-control"
                                    maxlength="20"
                                    required
                                >

                            </div>

                            <!-- Subject -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Subject
                                </label>

                                <input
                                    type="text"
                                    name="subject"
                                    class="form-control"
                                    maxlength="200"
                                >

                            </div>

                            <!-- Message -->

                            <div class="mb-3">

                                <label class="form-label">
                                    Message
                                </label>

                                <textarea
                                    name="message"
                                    class="form-control"
                                    rows="4"
                                    required
                                ></textarea>

                            </div>

                            <!-- Google reCAPTCHA -->

                            <div class="mb-3">

                                <div
                                    class="g-recaptcha"
                                    data-sitekey="<?= htmlspecialchars(
                                        RECAPTCHA_SITE_KEY,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                                ></div>

                            </div>

                            <!-- Submit -->

                            <button
                                type="submit"
                                class="btn btn-primary w-100"
                            >
                                Submit Enquiry
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>

</body>
</html>