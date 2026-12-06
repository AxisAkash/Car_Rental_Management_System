<?php
/**
 * Runs `php -l` on every PHP file in the project (except vendor/).
 * Usage: php bin/lint.php   (exit code 1 if any file has a syntax error)
 */
$root = dirname(__DIR__);
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$failed = 0;
$checked = 0;
foreach ($files as $file) {
    $path = $file->getPathname();
    if ($file->getExtension() !== 'php' || preg_match('#[\\\\/](vendor|\.git)[\\\\/]#', $path)) {
        continue;
    }
    $checked++;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
    if ($code !== 0) {
        $failed++;
        echo implode(PHP_EOL, $output), PHP_EOL;
    }
    $output = [];
}
echo "Checked {$checked} PHP files, {$failed} with syntax errors." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
