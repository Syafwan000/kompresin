<?php

use App\Providers\NativeAppServiceProvider;
use Native\Desktop\Builder\Builder;
use Native\Desktop\Drivers\Electron\Updater\GitHubProvider;

it('uses alpha release version and application identity defaults', function () {
    expect(config('nativephp.version'))->toBe('1.0.0-alpha.1')
        ->and(config('nativephp.app_id'))->toBe('com.kompresin.app')
        ->and(config('nativephp.author'))->toBe('Syafwan000 & PT. Desain Tiga Selaras')
        ->and(config('nativephp.copyright'))->toBe('Copyright © '.date('Y').' Syafwan000 & PT. Desain Tiga Selaras')
        ->and(config('nativephp.description'))->toBe('A desktop app for batch compression of JPG, PNG, and WebP images (up to 50 files) with quality and format control.')
        ->and(config('nativephp.website'))->toBe('https://github.com/Syafwan000/kompresin');
});

it('configures the GitHub updater for automatic download and install on quit', function () {
    expect(config('nativephp.updater.enabled'))->toBeTrue()
        ->and(config('nativephp.updater.default'))->toBe('github')
        ->and(config('nativephp.updater.auto_download'))->toBeTrue()
        ->and(config('nativephp.updater.auto_install_on_app_quit'))->toBeTrue()
        ->and(config('nativephp.updater.providers.github.owner'))->toBe('Syafwan000')
        ->and(config('nativephp.updater.providers.github.repo'))->toBe('kompresin')
        ->and(config('nativephp.updater.providers.github.private'))->toBeFalse()
        ->and(config('nativephp.updater.providers.github.releaseType'))->toBe('draft')
        ->and(config('nativephp.updater.providers.github.channel'))->toBe('latest')
        ->and(config('nativephp.updater.providers.github.vPrefixedTagName'))->toBeTrue();

    config(['nativephp.updater.providers.github.token' => 'test-only-token']);

    $provider = new GitHubProvider(config('nativephp.updater.providers.github'));

    expect($provider->builderOptions())->toMatchArray([
        'provider' => 'github',
        'repo' => 'kompresin',
        'owner' => 'Syafwan000',
        'private' => false,
        'channel' => 'latest',
        'releaseType' => 'draft',
        'vPrefixedTagName' => true,
    ])->not->toHaveKey('token')
        ->and($provider->environmentVariables())->toBe(['GH_TOKEN' => 'test-only-token']);
});

it('excludes development files from builds and strips secrets from the bundled env file', function () {
    expect(config('nativephp.cleanup_exclude_files'))
        ->toContain('tests', '.github', '.agents', '.vscode', 'AGENTS.md', 'CLAUDE.md')
        ->not->toContain('scripts', 'public');

    $envPath = tempnam(sys_get_temp_dir(), 'kompresin-env-');

    try {
        file_put_contents($envPath, implode("\n", [
            'APP_NAME=Kompresin',
            'APP_DEBUG=true',
            'GITHUB_TOKEN=super-secret-token',
            'AWS_ACCESS_KEY_ID=secret-key',
        ]));

        app(Builder::class)->cleanEnvFile($envPath);

        $cleaned = file_get_contents($envPath);

        expect($cleaned)->toContain('APP_NAME=Kompresin')
            ->not->toContain('APP_DEBUG', 'GITHUB_TOKEN', 'AWS_ACCESS_KEY_ID', 'super-secret-token');
    } finally {
        @unlink($envPath);
    }
});

it('raises PHP limits for 50x50 MB uploads in native builds', function () {
    $phpIni = app(NativeAppServiceProvider::class)->phpIni();

    expect($phpIni)->toBe([
        'memory_limit' => '1024M',
        'upload_max_filesize' => '64M',
        'post_max_size' => '2560M',
        'max_file_uploads' => '50',
    ]);
});
