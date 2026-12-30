<?php

use Illuminate\Support\Facades\Process;
use Symfony\Component\Filesystem\Filesystem;

it('runs electron binary setup in native dev without breaking composer install during builds', function () {
    $composer = json_decode(file_get_contents(base_path('composer.json')), true, flags: JSON_THROW_ON_ERROR);
    $scripts = $composer['scripts'];

    $ensureElectronIndex = array_search('node scripts/ensure-electron.cjs', $scripts['native:dev'], true);
    $concurrentlyIndex = array_search(
        'npx concurrently -k -c "#93c5fd,#c4b5fd" "php artisan native:run --no-interaction --no-dependencies" "npm run dev" --names=app,vite',
        $scripts['native:dev'],
        true,
    );

    expect($ensureElectronIndex)->not->toBeFalse()
        ->and($concurrentlyIndex)->not->toBeFalse()
        ->and($ensureElectronIndex)->toBeLessThan($concurrentlyIndex)
        ->and($scripts['post-install-cmd'])->toContain('@php scripts/composer-post-install.php')
        ->and(implode(' ', $scripts['post-install-cmd']))->not->toContain('ensure-electron')
        ->and(implode(' ', $scripts['post-update-cmd']))->not->toContain('ensure-electron');
});

it('skips native install when electron resources are absent in pruned build staging', function () {
    $tempRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nativephp-post-install-'.bin2hex(random_bytes(6));
    $filesystem = new Filesystem;

    try {
        $filesystem->mkdir($tempRoot);
        $filesystem->dumpFile($tempRoot.'/artisan', '<?php file_put_contents(__DIR__."/ran.txt", implode(" ", array_slice($argv, 1)));');

        $result = Process::env(['NATIVEPHP_POST_INSTALL_ROOT' => $tempRoot])
            ->run([PHP_BINARY, base_path('scripts/composer-post-install.php')]);

        expect($result->successful())->toBeTrue($result->errorOutput().$result->output())
            ->and($result->output())->toContain('Skipping native:install')
            ->and(is_file($tempRoot.'/ran.txt'))->toBeFalse();
    } finally {
        $filesystem->remove($tempRoot);
    }
});

it('runs native install non-interactively when electron resources exist', function () {
    $tempRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nativephp-post-install-'.bin2hex(random_bytes(6));
    $filesystem = new Filesystem;

    try {
        $filesystem->mkdir($tempRoot.'/vendor/nativephp/desktop/resources/electron');
        $filesystem->dumpFile($tempRoot.'/artisan', '<?php file_put_contents(__DIR__."/ran.txt", implode(" ", array_slice($argv, 1)));');
        $filesystem->dumpFile($tempRoot.'/vendor/nativephp/desktop/resources/electron/package.json', '{}');

        $result = Process::env(['NATIVEPHP_POST_INSTALL_ROOT' => $tempRoot])
            ->run([PHP_BINARY, base_path('scripts/composer-post-install.php')]);

        expect($result->successful())->toBeTrue($result->errorOutput().$result->output())
            ->and(file_get_contents($tempRoot.'/ran.txt'))->toBe('native:install --force --no-interaction --quiet');
    } finally {
        $filesystem->remove($tempRoot);
    }
});

it('registers staging cleanup before native build copies the app', function () {
    $prebuild = collect(config('nativephp.prebuild'))->implode(' ');

    expect($prebuild)->toContain('prepare-native-build.php');
});

it('removes staging app and leftover temp directories while preserving other build files', function () {
    $stagingRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nativephp-staging-'.bin2hex(random_bytes(6));
    $filesystem = new Filesystem;

    try {
        $filesystem->mkdir([
            $stagingRoot.'/app/vendor/acme/package',
            $stagingRoot.'/.aB1/d/vendor/leftover',
            $stagingRoot.'/php',
        ]);
        $filesystem->dumpFile($stagingRoot.'/app/vendor/acme/package/read-only.txt', 'cached');
        chmod($stagingRoot.'/app/vendor/acme/package/read-only.txt', 0444);
        $filesystem->dumpFile($stagingRoot.'/.aB1/d/vendor/leftover/file.txt', 'leftover');
        $filesystem->dumpFile($stagingRoot.'/.gitignore', 'app'.PHP_EOL);
        $filesystem->dumpFile($stagingRoot.'/php/php.exe', 'binary');

        $result = Process::env(['NATIVEPHP_BUILD_STAGING_PATH' => $stagingRoot])
            ->run([PHP_BINARY, base_path('scripts/prepare-native-build.php')]);

        expect($result->successful())->toBeTrue($result->errorOutput().$result->output())
            ->and(is_dir($stagingRoot.'/app'))->toBeFalse()
            ->and(is_dir($stagingRoot.'/.aB1'))->toBeFalse()
            ->and(is_file($stagingRoot.'/.gitignore'))->toBeTrue()
            ->and(is_file($stagingRoot.'/php/php.exe'))->toBeTrue();
    } finally {
        $filesystem->remove($stagingRoot);
    }
});
