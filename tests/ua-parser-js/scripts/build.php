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

use BrowscapHelper\Source\UaParserJsSource;

error_reporting(E_ERROR | E_WARNING | E_PARSE);
chdir(dirname(__DIR__));

require_once __DIR__ . '/../vendor/autoload.php';

$source        = new UaParserJsSource();
$baseMessage   = sprintf('reading from source %s ', $source->getName());
$messageLength = 0;
$tests         = [];

if ($source->isReady($baseMessage)) {
    foreach ($source->getProperties($baseMessage, $messageLength) as $uid => $test) {
        $tests[$uid] = [
            'headers' => $test->getHeaders(),
            'device' => $test->getDevice(),
            'client' => $test->getClient(),
            'platform' => $test->getOs(),
            'engine' => $test->getEngine(),
            'raw' => $test->getRaw(),
        ];
    }
}

// Get version from installed module's package.json
$package = json_decode(file_get_contents(__DIR__ . '/../node_modules/ua-parser-js/package.json'));
$version = $package->version;

echo json_encode([
    'tests' => $tests,
    'version' => $version,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
