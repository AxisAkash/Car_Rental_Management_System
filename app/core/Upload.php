<?php
class Upload
{
    public static function image(array $file, string $folder, bool $required = false): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new InvalidArgumentException('Image file is required.');
            }
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('File upload failed.');
        }

        if ($file['size'] > MAX_UPLOAD_SIZE) {
            throw new InvalidArgumentException('Image size must be 2MB or less.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];
        if (!isset($allowed[$mime])) {
            throw new InvalidArgumentException('Only JPEG and PNG images are allowed.');
        }

        $dir = public_path('uploads/' . trim($folder, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        $destination = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Could not save uploaded file.');
        }

        return 'uploads/' . trim($folder, '/') . '/' . $filename;
    }

    /**
     * Delete a previously uploaded file.
     * Only files inside public/uploads/ can be removed, so a database value such as
     * "assets/images/car.svg" or "../app/config/config.php" can never delete shared files.
     */
    public static function delete(?string $relativePath): bool
    {
        if (!$relativePath) {
            return false;
        }
        $uploadsRoot = realpath(public_path('uploads'));
        $file = realpath(public_path($relativePath));
        if ($uploadsRoot === false || $file === false || !is_file($file)) {
            return false;
        }
        if (!str_starts_with($file, $uploadsRoot . DIRECTORY_SEPARATOR)) {
            return false;
        }
        return unlink($file);
    }
}
