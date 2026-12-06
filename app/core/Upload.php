<?php
/**
 * Image uploads in two steps, so nothing is written to disk for a form that fails validation:
 *
 *   $checked = Upload::validate($_FILES['image'] ?? [], required: false); // throws on a bad file
 *   ... validate the rest of the form ...
 *   $path = Upload::store($checked, 'cars');                               // only now save it
 */
class Upload
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * Check an uploaded file without saving it.
     *
     * @return array{tmp_name:string,mime:string,extension:string}|null null when no file was sent
     * @throws InvalidArgumentException with a message that is safe to show the user
     */
    public static function validate(array $file, bool $required = false): ?array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new InvalidArgumentException('Please choose an image.');
            }
            return null;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > MAX_UPLOAD_SIZE) {
            throw new InvalidArgumentException('Image must be 2 MB or smaller.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            throw new InvalidArgumentException('The upload failed. Please try again.');
        }

        // Trust the file's actual bytes, not the browser-supplied name or type.
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime]) || @getimagesize($file['tmp_name']) === false) {
            throw new InvalidArgumentException('Only JPEG and PNG images are allowed.');
        }

        return ['tmp_name' => $file['tmp_name'], 'mime' => $mime, 'extension' => self::ALLOWED[$mime]];
    }

    /** Save a file returned by validate() under public/uploads/<folder>/ with a random name. */
    public static function store(array $checked, string $folder): string
    {
        $folder = trim($folder, '/');
        $dir = public_path('uploads/' . $folder);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Could not create upload folder {$dir}");
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $checked['extension'];
        if (!move_uploaded_file($checked['tmp_name'], $dir . '/' . $filename)) {
            throw new RuntimeException('Could not save uploaded file.');
        }
        return 'uploads/' . $folder . '/' . $filename;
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
