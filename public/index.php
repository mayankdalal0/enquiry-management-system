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
                            enctype="multipart/form-data"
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
<!-- File Attachments -->

<div class="mb-4">

    <label for="attachments" class="form-label fw-semibold">
        Upload Supporting Documents
    </label>

    <input
        type="file"
        name="attachments[]"
        id="attachments"
        class="form-control"
        multiple
        accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx"
    >

    <div class="form-text">
        Allowed formats: JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX.
        Maximum 5 files, 5 MB each.
    </div>

</div>

<!-- Selected File Previews -->

<div id="filePreviewContainer" class="row g-3 mb-4">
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
                                name="submit"
                            >
                                Submit Enquiry
                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>

    </div>
<script>

const fileInput = document.getElementById('attachments');

const previewContainer = document.getElementById('filePreviewContainer');

const MAX_FILES = 5;

const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5 MB

const allowedExtensions = [
    'jpg',
    'jpeg',
    'png',
    'webp',
    'pdf',
    'doc',
    'docx',
    'xls',
    'xlsx'
];

function displayFilePreviews() {

    previewContainer.innerHTML = '';

    const files = Array.from(fileInput.files);

    files.forEach((file, index) => {

        const extension = file.name.split('.').pop().toLowerCase();

        const card = document.createElement('div');

        card.className = 'col-md-4 col-sm-6';

        const box = document.createElement('div');

        box.className = 'card h-100';

        const body = document.createElement('div');

        body.className = 'card-body';

        // File name
        const fileName = document.createElement('p');

        fileName.className = 'fw-semibold text-break mb-2';

        fileName.textContent = file.name;

        body.appendChild(fileName);

        // File preview
        if (['jpg', 'jpeg', 'png', 'webp'].includes(extension)) {

            const image = document.createElement('img');

            image.src = URL.createObjectURL(file);

            image.className = 'img-fluid rounded mb-3';

            image.style.maxHeight = '150px';

            image.style.objectFit = 'contain';

            body.appendChild(image);

        } else if (extension === 'pdf') {

            const pdf = document.createElement('iframe');

            pdf.src = URL.createObjectURL(file);

            pdf.style.width = '100%';

            pdf.style.height = '150px';

            pdf.className = 'mb-3 border rounded';

            pdf.title = 'PDF preview';

            body.appendChild(pdf);

        } else {

            const fileInfo = document.createElement('div');

            fileInfo.className = 'bg-light rounded p-4 text-center mb-3';

            const icon = document.createElement('i');

            icon.className = 'bi bi-file-earmark-text display-4';

            fileInfo.appendChild(icon);

            const message = document.createElement('p');

            message.className = 'small text-muted mb-0';

            message.textContent = extension.toUpperCase() + ' document';

            fileInfo.appendChild(message);

            body.appendChild(fileInfo);

        }

        // File size
        const fileSize = document.createElement('p');

        fileSize.className = 'small text-muted';

        fileSize.textContent =
            (file.size / (1024 * 1024)).toFixed(2) + ' MB';

        body.appendChild(fileSize);

        // Remove button
        const removeButton = document.createElement('button');

        removeButton.type = 'button';

        removeButton.className = 'btn btn-sm btn-outline-danger';

        removeButton.textContent = 'Remove';

        removeButton.addEventListener('click', () => {

            const dataTransfer = new DataTransfer();

            files.forEach((selectedFile, fileIndex) => {

                if (fileIndex !== index) {
                    dataTransfer.items.add(selectedFile);
                }

            });

            fileInput.files = dataTransfer.files;

            displayFilePreviews();

        });

        body.appendChild(removeButton);

        box.appendChild(body);

        card.appendChild(box);

        previewContainer.appendChild(card);

    });

}


// File selection event

fileInput.addEventListener('change', function () {

    const files = Array.from(this.files);

    // Maximum file count
    if (files.length > MAX_FILES) {

        alert('You can upload a maximum of 5 files.');

        this.value = '';

        previewContainer.innerHTML = '';

        return;
    }

    // Validate each file
    for (const file of files) {

        const extension = file.name.split('.').pop().toLowerCase();

        if (!allowedExtensions.includes(extension)) {

            alert('Invalid file format: ' + file.name);

            this.value = '';

            previewContainer.innerHTML = '';

            return;
        }

        if (file.size > MAX_FILE_SIZE) {

            alert('File size cannot exceed 5 MB: ' + file.name);

            this.value = '';

            previewContainer.innerHTML = '';

            return;
        }

    }

    displayFilePreviews();

});

</script>
</body>
</html>