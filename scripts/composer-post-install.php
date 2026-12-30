<?php

declare(strict_types=1);

/**
 * Runs `native:install` after `composer install`, except inside NativePHP's
 * pruned build staging directory.
 *
 * During `native:build`, `PrunesVendorDirectory` runs `composer install --no-dev`
 * inside `vendor/nativephp/desktop/resources/build/app` with a 300-second timeout.
 * That copy intentionally excludes `vendor/nativephp/desktop/resources`, so
 * `native:install` cannot find the Electron `package.json` and ends up running
 * `npm install` against the Laravel app's root `package.json`. That extracts all
 * devDependencies (hundreds of MB in `node_modules`, such as `@iconify/json`) into
 * the build folder, pushes `composer install` past its timeout, and the files get
 * bundled into the installer via `extraResources`.
 */
$projectRoot = getenv('NATIVEPHP_POST_INSTALL_ROOT') ?: dirname(__DIR__);
$electronPackageJson = $projectRoot.'/vendor/nativephp/desktop/resources/electron/package.json';

if (! is_file($electronPackageJson)) {
    echo '[post-install] Skipping native:install (Electron resources are not present in this directory).'.PHP_EOL;
    exit(0);
}

$process = proc_open(
    [PHP_BINARY, $projectRoot.'/artisan', 'native:install', '--force', '--no-interaction', '--quiet'],
    [
        0 => ['pipe', 'r'],
        1 => STDOUT,
        2 => STDERR,
    ],
    $pipes,
    $projectRoot,
);

if (! is_resource($process)) {
    fwrite(STDERR, '[post-install] Failed to start native:install.'.PHP_EOL);
    exit(1);
}

fclose($pipes[0]);

exit(proc_close($process));
