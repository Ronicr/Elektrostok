<?php

/**
 * Pemeriksa sintaks PHP tanpa menjalankan aplikasi.
 *
 * Cara pakai (dari folder proyek):
 *   php cek-sintaks.php
 *
 * Yang diperiksa: folder app, bootstrap, config, database, lang, routes, tests, dan - bila sudah ada -
 * hasil kompilasi Blade di storage/framework/views (buat dulu dengan: php artisan view:cache).
 * Dengan begitu kesalahan sintaks pada file PHP maupun file Blade ketahuan sekaligus.
 */

$folders = ['app', 'bootstrap', 'config', 'database', 'lang', 'routes', 'tests', 'storage/framework/views'];
$checked = 0;
$errors = 0;

foreach ($folders as $folder) {
    $path = __DIR__.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $folder);

    if (! is_dir($path)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }

        $checked++;

        try {
            token_get_all(file_get_contents($file->getPathname()), TOKEN_PARSE);
        } catch (ParseError $e) {
            $errors++;
            echo 'GALAT SINTAKS: '.$file->getPathname().' (baris '.$e->getLine().'): '.$e->getMessage().PHP_EOL;
        }
    }
}

echo PHP_EOL.'Diperiksa: '.$checked.' file PHP. Kesalahan sintaks: '.$errors.PHP_EOL;

exit($errors > 0 ? 1 : 0);
