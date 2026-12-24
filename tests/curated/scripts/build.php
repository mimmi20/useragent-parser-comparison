<?php

/**
 * This file is part of the mimmi20/useragent-parser-comparison package.
 *
 * Copyright (c) 2015-2026, Thomas Mueller <mimmi20@live.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types = 1);

use BrowserDetector\Iterator\FilterIterator;
use Ramsey\Uuid\Uuid;

error_reporting(E_ERROR | E_WARNING | E_PARSE);
chdir(dirname(__DIR__));

require_once __DIR__ . '/../vendor/autoload.php';

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../files'));
$files    = new FilterIterator($iterator, 'php');

$tests = [];

foreach ($files as $file) {
    /** @var SplFileInfo $file */
    $pathName = $file->getPathname();
    $pathName = str_replace('\\', '/', $pathName);

    $provider = include $pathName;

    foreach ($provider as $ua => $properties) {
        $uid = Uuid::uuid4()->toString();

        $tests[$uid] = array_merge(
            [
                'headers' => ['user-agent' => $ua],
            ],
            $properties,
            [
                'raw' => null,
                'file' => $pathName,
            ],
        );
    }
}

echo json_encode(
    ['tests' => $tests],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
);
