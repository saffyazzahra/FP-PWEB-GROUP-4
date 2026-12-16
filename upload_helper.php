<?php
// upload limits and allowed image types for item and claim photos
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);
define('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp']);
define('UPLOAD_ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp']);

// validate uploaded image by size, real MIME type, and extension, then save with a random name
function handle_upload($file_field, &$error) {
    if (!isset($_FILES[$file_field]) || $_FILES[$file_field]['error'] !== UPLOAD_ERR_OK) {
        $error = "No file uploaded or upload error.";
        return false;
    }

    $file = $_FILES[$file_field];

    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $error = "File too large (max 2MB).";
        return false;
    }

    // inspect actual file bytes rather than trusting browser headers or filenames
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $real_mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($real_mime, UPLOAD_ALLOWED_MIME, true)) {
        $error = "Invalid file type.";
        return false;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
        $error = "Invalid file extension.";
        return false;
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // generate a random filename to prevent path traversal or double-extension tricks
    $new_filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = UPLOAD_DIR . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = "Failed to save uploaded file.";
        return false;
    }

    return $new_filename;
}
?>
