<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$requireBranding = $argc === 2 && $argv[1] === '--require-transfer-assets';
if ($argc !== 1 && !$requireBranding) {
    fwrite(STDERR, "Usage: php scripts/publication-integrity.php [--require-transfer-assets]\n");
    exit(2);
}

try {
    $root = dirname(__DIR__);
    $manifestPath = 'publication-files.json';
    $manifest = json_decode((string)file_get_contents($root.'/'.$manifestPath), true, 32, JSON_THROW_ON_ERROR);
    if (($manifest['format'] ?? null) !== 1 || !is_array($manifest['files'] ?? null)
        || !in_array($manifest['branding'] ?? null, ['withheld', 'included'], true)) {
        throw new RuntimeException('Invalid manifest header.');
    }

    $files = $manifest['files'];
    $required = [
        '.gitattributes', '.env.example', '.htaccess', 'README.md', 'SECURITY.md',
        'LICENSE', 'THIRD_PARTY_NOTICES.md', 'docs/GALLERY.md', 'docs/INDEX.md', 'docs/ARCHITECTURE.md', 'docs/PERMISSIONS_MATRIX.md',
        'docs/INSTALL.md', 'docs/OPERATIONS.md', 'docs/TESTING.md',
        'docs/README.fr.md', 'docs/README.ar.md', 'index.php', 'login.php', 'logout.php', 'register.php',
        'dashboard/dashboard.php', 'dashboard/applications.php', 'dashboard/account-new.php',
        'dashboard/clubs.php', 'dashboard/evenements.php', 'dashboard/messages.php',
        'dashboard/notifications.php', 'dashboard/settings.php', 'config/database.php', 'config/database-target.php',
        'includes/bootstrap.php', 'includes/icon-registry.php', 'assets/css/style.css', 'assets/js/ui.js',
        'assets/icons/lucide/LICENSE.txt', 'deployment/schema.sql',
        'migrations/001_membership_applications.sql', 'migrations/002_account_lifecycle.sql',
        'migrations/004_club_membership_lifecycle.sql', 'migrations/005_unique_club_names.sql',
        'scripts/provision-administrator.php', 'scripts/publication-integrity.php',
    ];
    foreach ($required as $path) {
        if (!isset($files[$path])) {
            throw new RuntimeException('Required file missing from the inventory.');
        }
    }
    if (!preg_match('/^\* -text\r?$/m', (string)file_get_contents($root.'/.gitattributes'))) {
        throw new RuntimeException('Required Git checkout attribute missing.');
    }

    $expected = [];
    $casefolded = [];
    foreach ($files as $path => $record) {
        if (!is_string($path) || preg_match('~^[A-Za-z0-9._/-]+$~D', $path) !== 1
            || str_starts_with($path, '/') || preg_match('~(^|/)\.{1,2}(/|$)|//~', $path)
            || preg_match('~(?:^|/)(?:\.git|\.env(?:\.[^/]+)?|vendor|node_modules|storage|sessions|test-results|playwright-report)(?:/|$)~iD', $path)
                && $path !== '.env.example'
            || preg_match('~(?:\.age|\.zip|\.pem|\.pfx|\.p12|\.key|\.dump|\.bak|\.sqlite\d*|\.log|actors\.json|receipt\.json)$~iD', $path)
            || isset($casefolded[strtolower($path)]) || $path === $manifestPath
            || !is_array($record) || count($record) !== 2
            || !is_int($record['bytes'] ?? null) || $record['bytes'] < 0
            || !is_string($record['sha256'] ?? null) || !preg_match('/^[0-9a-f]{64}$/D', $record['sha256'])) {
            throw new RuntimeException('Rejected an invalid, sensitive or ambiguous inventory entry.');
        }
        $casefolded[strtolower($path)] = true;
        $expected[$path] = true;
    }

    $actual = [];
    $directory = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
    $withoutGit = new RecursiveCallbackFilterIterator($directory, static function (SplFileInfo $file) use ($root): bool {
        if ($file->isLink()) {
            throw new RuntimeException('Links are forbidden in a publication export.');
        }
        return $file->getPathname() !== $root.DIRECTORY_SEPARATOR.'.git';
    });
    foreach (new RecursiveIteratorIterator($withoutGit) as $file) {
        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root) + 1));
        if (!$file->isFile() || (!isset($expected[$relative]) && $relative !== $manifestPath)) {
            throw new RuntimeException('An unlisted or nonregular export entry was found.');
        }
        $actual[$relative] = true;
    }
    if (count($actual) !== count($expected) + 1 || array_diff_key($expected, $actual)) {
        throw new RuntimeException('The export does not contain the complete inventory.');
    }
    foreach ($files as $path => $record) {
        if (filesize($root.'/'.$path) !== $record['bytes'] || hash_file('sha256', $root.'/'.$path) !== $record['sha256']) {
            throw new RuntimeException('Byte verification failed for '.$path.'.');
        }
    }

    $registry = require $root.'/includes/icon-registry.php';
    $icons = [];
    foreach ($registry as $icon => $approvedHash) {
        $path = 'assets/icons/lucide/'.$icon.'.svg';
        $icons[$path] = true;
        if (($files[$path]['sha256'] ?? null) !== $approvedHash) {
            throw new RuntimeException('An approved icon does not match its runtime integrity hash.');
        }
    }
    $listedIcons = array_filter(array_keys($files), static fn(string $path): bool => preg_match('~^assets/icons/lucide/[^/]+\.svg$~D', $path) === 1);
    if (count($icons) !== 43 || count($listedIcons) !== count($icons)) {
        throw new RuntimeException('The approved icon set is incomplete or has unexpected files.');
    }

    $brandingIncluded = $manifest['branding'] === 'included';
    if ($brandingIncluded !== isset($files['assets/images/logo.png'])) {
        throw new RuntimeException('Branding disposition and inventory differ.');
    }
    if ($requireBranding && !$brandingIncluded) {
        fwrite(STDERR, "BLOCKED: approved branding must be present before transfer.\n");
        exit(3);
    }

    echo 'PASS: '.count($actual).' inventory files, 43 icons and exact bytes verified. '
        .($brandingIncluded ? 'Branding included.' : 'Branding withheld; local review only.').PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Publication integrity failed. '.$error->getMessage().PHP_EOL);
    exit(1);
}
