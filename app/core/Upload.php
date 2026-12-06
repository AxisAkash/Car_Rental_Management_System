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
        $size = @getimagesize($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime]) || $size === false) {
            throw new InvalidArgumentException('Only JPEG and PNG images are allowed.');
        }
        // Decoding a huge image needs lots of memory (width x height x 4 bytes), so cap it.
        if ($size[0] * $size[1] > 25_000_000) {
            throw new InvalidArgumentException('Image dimensions are too large. Please use a photo under 25 megapixels.');
        }

        return ['tmp_name' => $file['tmp_name'], 'mime' => $mime, 'extension' => self::ALLOWED[$mime]];
    }

    /**
     * Save a file returned by validate() under public/uploads/<folder>/ with a random name.
     *
     * With GD available the image is resized so its longest side is at most $maxSize pixels
     * and re-encoded. Re-encoding writes fresh pixels only, which strips EXIF data such as
     * GPS location and drops anything hidden inside the file.
     */
    public static function store(array $checked, string $folder, int $maxSize = 1600): string
    {
        $folder = trim($folder, '/');
        $dir = public_path('uploads/' . $folder);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException("Could not create upload folder {$dir}");
        }

        $filename = bin2hex(random_bytes(12)) . '.' . $checked['extension'];
        $destination = $dir . '/' . $filename;

        if (extension_loaded('gd')) {
            self::resizeAndReencode($checked['tmp_name'], $checked['mime'], $destination, $maxSize);
        } elseif (!move_uploaded_file($checked['tmp_name'], $destination)) {
            throw new RuntimeException('Could not save uploaded file.');
        }
        return 'uploads/' . $folder . '/' . $filename;
    }

    private static function resizeAndReencode(string $source, string $mime, string $destination, int $maxSize): void
    {
        $image = $mime === 'image/png' ? @imagecreatefrompng($source) : @imagecreatefromjpeg($source);
        if ($image === false) {
            throw new InvalidArgumentException('This image could not be read. Please try another file.');
        }

        // Phone photos are often stored sideways with an EXIF "rotate me" flag; apply it.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                imagedestroy($image);
                $image = $rotated;
            }
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxSize / max($width, $height));
        if ($scale < 1) {
            $newWidth = (int) round($width * $scale);
            $newHeight = (int) round($height * $scale);
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            if ($mime === 'image/png') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        $saved = $mime === 'image/png' ? imagepng($image, $destination, 6) : imagejpeg($image, $destination, 82);
        imagedestroy($image);
        if (!$saved) {
            throw new RuntimeException('Could not save uploaded file.');
        }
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
