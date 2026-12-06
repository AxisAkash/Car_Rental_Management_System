<?php
/**
 * Create an admin account from the command line.
 *
 *   php database/create-admin.php "Full Name" admin@example.com
 *
 * You are asked for the password, so it never ends up in your shell history.
 * Public sign-up only creates members; this script (or an existing admin in the
 * dashboard) is the only way to create an admin.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

[$script, $name, $email] = array_pad($argv, 3, '');
$email = strtolower(trim($email));
if (trim($name) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php database/create-admin.php \"Full Name\" admin@example.com\n");
    exit(1);
}

echo 'Password (8+ characters, letters and numbers): ';
$password = trim((string) fgets(STDIN));
$validator = (new Validator())->password('password', $password);
if (!$validator->passes()) {
    fwrite(STDERR, $validator->errors['password'] . "\n");
    exit(1);
}

$users = new User();
if ($users->findByEmail($email)) {
    fwrite(STDERR, "A user with that email already exists.\n");
    exit(1);
}
$users->createAdmin(['name' => trim($name), 'email' => $email, 'password' => $password, 'address' => BRAND_ADDRESS, 'phone' => '-']);
echo "Admin {$email} created.\n";
