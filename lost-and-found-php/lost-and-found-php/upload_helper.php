<?php
// upload_helper.php — shared, validated file upload.
// Used for item photos AND claim evidence photos, so it's only built once, correctly.
// Owned by Person A. Everyone else: don't write your own upload logic, call handle_upload().

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2MB
define('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp']);
define('UPLOAD_ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp']);

/**
 * Validates and saves an uploaded file.
 * @param string $file_field  the <input type="file" name="..."> field name
 * @param string &$error      set to a human-readable message on failure
 * @return string|false       the new safe filename on success, or false on failure
 */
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

    // Check the REAL file content, not the filename or the client-sent Content-Type —
    // both of those can be faked.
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

    // We generate the filename ourselves — never trust or reuse the client's filename
    // (this alone defeats double-extension and null-byte tricks, since nothing
    // the client sent ends up in the final stored name).
    $new_filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = UPLOAD_DIR . $new_filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = "Failed to save uploaded file.";
        return false;
    }

    return $new_filename;
}
?>
