<?php

/**
 * Bouwt `setup.tar.gz` — het artefact dat op api.burovoordeboeg.nl/env/ komt en
 * dat `bvdb:setup` (src/Installer/Setup.php) tijdens een installatie ophaalt.
 *
 * De canonieke, versiebeheerde payload staat in `build/templates/` en wordt
 * 1-op-1 als `setup/` in de tarball geplaatst:
 *
 *     build/templates/config/config.php  ->  setup/config/config.php
 *     build/templates/.env               ->  setup/.env   (template met
 *                                             WP_HOME=DOMAIN, WPSALTS-marker,
 *                                             zonder Sentry/licenties)
 *     build/templates/index.php          ->  setup/index.php
 *     build/templates/wp-config.php      ->  setup/wp-config.php
 *     build/templates/.htaccess          ->  setup/.htaccess
 *
 * Ter controle valideren we dat elk `setup_map`-bronpad (composer.json →
 * extra.bvdb.setup_map) ook echt in de payload zit — zo loopt de tarball nooit
 * uit de pas met wat Setup.php verwacht.
 *
 * Bewust GEEN vendor/ of .security/: Setup.php kopieert alleen de setup_map-
 * entries, dus die zouden dode ballast zijn.
 *
 * Gebruik:  composer run build:setup
 * Upload:   handmatig naar api.burovoordeboeg.nl/env/setup.tar.gz
 */

$root = dirname(__DIR__);
$payload = $root . '/build/templates';
$stagingRoot = $root . '/.build';
$setupDir = $stagingRoot . '/setup';
$output = $root . '/setup.tar.gz';

if (! is_dir($payload)) {
    fwrite(STDERR, "Payload-map ontbreekt: {$payload}\n");
    exit(1);
}

// Valideer de payload tegen composer.json → extra.bvdb.setup_map.
$composer = json_decode((string) file_get_contents($root . '/composer.json'), true);
$map = is_array($composer) ? ($composer['extra']['bvdb']['setup_map'] ?? []) : [];

foreach (array_keys((array) $map) as $source) {
    // ray.php is optioneel (zit niet in de payload); de rest is verplicht.
    if ($source === 'ray.php') {
        continue;
    }

    if (! file_exists($payload . '/' . ltrim((string) $source, '/'))) {
        fwrite(STDERR, "Ontbreekt in build/templates: {$source} (staat wel in setup_map)\n");
        exit(1);
    }
}

// Schone staging-map en payload als `setup/` neerzetten.
rrmdir($stagingRoot);
mkdir($stagingRoot, 0775, true);
copyPath($payload, $setupDir);

// Archiveren via systeem-`tar` (betrouwbaar met dotfiles als .env/.htaccess).
@unlink($output);
$command = sprintf(
    'COPYFILE_DISABLE=1 tar --exclude .DS_Store -czf %s -C %s setup',
    escapeshellarg($output),
    escapeshellarg($stagingRoot),
);
exec($command, $tarOutput, $exitCode);

rrmdir($stagingRoot);

if ($exitCode !== 0) {
    fwrite(STDERR, "tar faalde (exit {$exitCode}).\n");
    exit(1);
}

$bytes = (int) filesize($output);
printf("\n✅ %s gebouwd (%d KB)\n", basename($output), (int) round($bytes / 1024));
echo "   Upload dit bestand naar api.burovoordeboeg.nl/env/setup.tar.gz\n";

/**
 * Kopieer een bestand of (recursief) een map, inclusief dotfiles.
 */
function copyPath(string $source, string $destination): void
{
    if (is_dir($source)) {
        mkdir($destination, 0775, true);

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($items as $item) {
            $relative = substr($item->getPathname(), strlen($source) + 1);
            $target = $destination . '/' . $relative;
            $item->isDir() ? @mkdir($target, 0775, true) : copy($item->getPathname(), $target);
        }

        return;
    }

    $parent = dirname($destination);
    if (! is_dir($parent)) {
        mkdir($parent, 0775, true);
    }

    copy($source, $destination);
}

/**
 * Verwijder een map recursief (no-op als 'ie niet bestaat).
 */
function rrmdir(string $path): void
{
    if (! is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );

    foreach ($items as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }

    @rmdir($path);
}
