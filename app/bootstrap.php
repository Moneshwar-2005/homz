<?php
date_default_timezone_set('Asia/Kolkata');

// Load .env variables
$envPath = __DIR__ . '/../.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0)
            continue;
        list($name, $value) = explode('=', $line, 2);
        putenv(trim($name) . "=" . trim($value));
    }
}

require_once __DIR__ . '/Helpers/SessionHelper.php';
require_once __DIR__ . '/Helpers/functions.php';
require_once __DIR__ . '/../vendor/autoload.php';

spl_autoload_register(function ($class) {


    // 1. Handle Namespaced Classes (PSR-4 style relative to app/)
    $relativeClass = str_replace('\\', '/', $class);
    $networkPath = __DIR__ . '/' . $relativeClass . '.php';
    if (file_exists($networkPath)) {
        require_once $networkPath;
        return;
    }

    // 2. Handle Legacy Flat Classes (search in specific folders)
    $paths = [
        __DIR__ . '/Controllers/',
        __DIR__ . '/Services/',
        __DIR__ . '/Repositories/',
        __DIR__ . '/Middleware/',
        __DIR__ . '/Models/',
        __DIR__ . '/Helpers/',
        __DIR__ . '/Core/',
        __DIR__ . '/Traits/',
    ];

    foreach ($paths as $path) {
        // 2a. Check direct file
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }

        // 2b. Check in subfolders (e.g., Services/Sales/EstimateService.php)
        // This allows organizing files into modules like "Sales", "HR", etc.
        if (is_dir($path)) {
            $subfolders = glob($path . '*', GLOB_ONLYDIR);
            foreach ($subfolders as $subfolder) {
                $file = $subfolder . '/' . $class . '.php';
                if (file_exists($file)) {
                    require_once $file;
                    return;
                }
            }
        }
    }
});
