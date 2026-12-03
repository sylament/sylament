<?php

declare(strict_types=1);

// composer test:dependencies: runs composer-dependency-analyser over each package's composer.json against the root
// vendor/, which the analyser reads from beside that composer.json, so the run links it there for its duration.
$root = dirname(__DIR__, 3);
$failed = false;

foreach (glob("{$root}/packages/*/composer.json") ?: [] as $manifest) {
    $package = basename(dirname($manifest));
    $link = dirname($manifest) . '/vendor';

    if (is_link($link)) {
        unlink($link);
    }

    if (!symlink('../../vendor', $link)) {
        throw new RuntimeException("Unable to link {$link} to the root vendor/.");
    }

    try {
        echo "{$package}\n";
        putenv("SYLAMENT_PACKAGE={$package}");
        passthru(sprintf(
            '%s %s --composer-json=%s --config=%s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg("{$root}/vendor/bin/composer-dependency-analyser"),
            escapeshellarg($manifest),
            escapeshellarg("{$root}/composer-dependency-analyser.php"),
        ), $code);
    } finally {
        unlink($link);
    }

    $failed = $failed || 0 !== $code;
}

exit($failed ? 1 : 0);
