<?php

declare(strict_types=1);

/**
 * Clears NativePHP's staging build directory before `native:build` copies the app.
 *
 * Symfony's Filesystem::remove() ignores rmdir() failures on child directories and
 * then throws an IOException when rmdir() on the top-level directory fails. On
 * Windows, NTFS can briefly report "Directory not empty" right after thousands of
 * files have been unlinked, which makes repeat `native:build` runs fail at
 * "Copying App to build directory".
 */
function removeNativeBuildStagingPath(string $path): bool
{
    clearstatcache(true, $path);

    if (is_link($path) || is_file($path)) {
        @chmod($path, 0666);
        @unlink($path);
        clearstatcache(true, $path);

        return ! file_exists($path) && ! is_link($path);
    }

    if (! is_dir($path)) {
        return true;
    }

    for ($attempt = 0; $attempt < 5; $attempt++) {
        emptyNativeBuildStagingDirectory($path);

        clearstatcache(true, $path);
        @rmdir($path);
        clearstatcache(true, $path);

        if (! file_exists($path)) {
            return true;
        }

        usleep(250_000 * ($attempt + 1));
    }

    if (PHP_OS_FAMILY === 'Windows') {
        exec('rd /s /q '.escapeshellarg($path).' 2>&1');
    } else {
        exec('rm -rf '.escapeshellarg($path).' 2>&1');
    }

    clearstatcache(true, $path);

    return ! file_exists($path);
}

/**
 * Deletes all files and child directories inside a directory without throwing.
 */
function emptyNativeBuildStagingDirectory(string $directory): void
{
    try {
        $items = new FilesystemIterator(
            $directory,
            FilesystemIterator::CURRENT_AS_PATHNAME | FilesystemIterator::SKIP_DOTS,
        );
    } catch (UnexpectedValueException) {
        return;
    }

    foreach ($items as $item) {
        if (is_link($item) || is_file($item)) {
            @chmod($item, 0666);
            @unlink($item);
        } elseif (is_dir($item)) {
            emptyNativeBuildStagingDirectory($item);
            clearstatcache(true, $item);
            @rmdir($item);
        }
    }
}

$stagingRoot = getenv('NATIVEPHP_BUILD_STAGING_PATH') ?: dirname(__DIR__).'/vendor/nativephp/desktop/resources/build';
$targets = [$stagingRoot.DIRECTORY_SEPARATOR.'app'];

if (is_dir($stagingRoot)) {
    foreach (new DirectoryIterator($stagingRoot) as $entry) {
        // Symfony renames `app` to a temporary dot-directory (e.g. `.aB1`) while
        // deleting it and can leave it behind when deletion fails halfway through.
        if ($entry->isDir() && ! $entry->isLink() && preg_match('/^\.[A-Za-z0-9_-]{3}$/', $entry->getFilename()) === 1) {
            $targets[] = $entry->getPathname();
        }
    }
}

$failed = false;

foreach ($targets as $target) {
    if (! removeNativeBuildStagingPath($target)) {
        fwrite(STDERR, "[prepare-native-build] Failed to remove: {$target}".PHP_EOL);
        $failed = true;
    }
}

if ($failed) {
    exit(1);
}

echo '[prepare-native-build] Staging build directory is clean.'.PHP_EOL;
exit(0);
