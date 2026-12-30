const fs = require('fs');
const path = require('path');
const { spawnSync } = require('child_process');

const projectRoot = path.resolve(__dirname, '..');
const electronDir = path.join(
    projectRoot,
    'vendor',
    'nativephp',
    'desktop',
    'resources',
    'electron',
);
const electronPackageJson = path.join(electronDir, 'package.json');
const electronModuleDir = path.join(electronDir, 'node_modules', 'electron');
const installScript = path.join(electronModuleDir, 'install.js');
const pathFile = path.join(electronModuleDir, 'path.txt');
const distDir = path.join(electronModuleDir, 'dist');

function run(command, cwd) {
    const result = spawnSync(command, {
        cwd,
        stdio: 'inherit',
        shell: true,
    });

    if (result.error) {
        console.error(`[ensure-electron] Failed to run "${command}": ${result.error.message}`);
    }

    return result.status === 0;
}

function hasElectronBinary() {
    if (!fs.existsSync(pathFile)) {
        return false;
    }

    const relativePath = fs.readFileSync(pathFile, 'utf8').trim();

    return relativePath !== '' && fs.existsSync(path.join(distDir, relativePath));
}

if (!fs.existsSync(electronPackageJson)) {
    console.error(
        '[ensure-electron] NativePHP electron resources not found in vendor. Run "composer install" first.',
    );
    process.exit(1);
}

if (!fs.existsSync(path.join(electronDir, 'node_modules')) && !run('npm install', electronDir)) {
    console.error('[ensure-electron] Failed to install electron dependencies.');
    process.exit(1);
}

if (!fs.existsSync(installScript) && !run('npm install', electronDir)) {
    console.error('[ensure-electron] Failed to install electron dependencies.');
    process.exit(1);
}

if (hasElectronBinary()) {
    process.exit(0);
}

console.log('[ensure-electron] Electron binary not found, downloading it now...');

if (!run(`"${process.execPath}" "${installScript}"`, electronDir) || !hasElectronBinary()) {
    console.error(
        '[ensure-electron] Electron binary could not be installed. Try running "composer install" again.',
    );
    process.exit(1);
}

console.log('[ensure-electron] Electron binary is ready.');
