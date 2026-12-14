<?php

/**
 * Autoloader centralizado compatible con PSR-12 y sistemas Linux case-sensitive.
 */

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $basePath = dirname(__DIR__);

    $classMap = [
        'Database' => $basePath . '/config/database.php',
        'ClassModel' => $basePath . '/models/Class.php',
    ];

    if (isset($classMap[$class]) && is_file($classMap[$class])) {
        require_once $classMap[$class];
        return;
    }

    $directories = [
        $basePath . '/config/',
        $basePath . '/models/',
        $basePath . '/controllers/',
    ];

    foreach ($directories as $directory) {
        $file = $directory . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
