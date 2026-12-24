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

ini_set('memory_limit', '-1');
ini_set('max_execution_time', '-1');

$uaPos       = array_search('--ua', $argv, strict: true);
$hasUa       = false;
$agentString = '';

if ($uaPos !== false) {
    $hasUa = true;

    $agentString = $argv[2];
}

$start = microtime(as_float: true);

require_once __DIR__ . '/../vendor/autoload.php';

use Composer\InstalledVersions;
use EndorphinStudio\Detector\Detector;

$detector = new Detector();

$detector->analyse('Test String');
$initTime = microtime(as_float: true) - $start;

/**
 * Get the last change date of the provider
 *
 * @throws Exception
 */
$lastUpdate = static function (string $packageName): string | null {
    $installed = json_decode(
        file_get_contents('vendor/composer/installed.json'),
        associative: true,
        depth: 512,
        flags: JSON_THROW_ON_ERROR,
    );

    $filtered = array_filter(
        $installed['packages'],
        static fn (array $value): bool => array_key_exists('name', $value)
            && $packageName === $value['name'],
    );

    if ($filtered === []) {
        return null;
    }

    $filtered = reset($filtered);

    if ($filtered === [] || !array_key_exists('time', $filtered)) {
        return null;
    }

    return (new DateTimeImmutable($filtered['time']))->format('Y-m-d h:i:s');
};

$output = [
    'hasUa' => $hasUa,
    'headers' => ['user-agent' => $agentString],
    'result' => [
        'parsed' => null,
        'err' => null,
    ],
    'parse_time' => 0,
    'init_time' => $initTime,
    'memory_used' => 0,
    'version' => InstalledVersions::getPrettyVersion('endorphin-studio/browser-detector'),
    'last_updated' => $lastUpdate('endorphin-studio/browser-detector'),
];

if ($hasUa) {
    $start = microtime(as_float: true);
    $r     = $detector->analyse($agentString);
    $end   = microtime(as_float: true) - $start;

    $r = json_decode(json_encode($r));

    $output['result']['parsed'] = [
        'device' => [
            'architecture' => null,
            'deviceName' => $r->device->model ?? $r->device->name ?? null,
            'marketingName' => null,
            'manufacturer' => null,
            'brand' => null,
            'dualOrientation' => null,
            'simCount' => null,
            'display' => [
                'width' => null,
                'height' => null,
                'touch' => $r->isTouch ?? null,
                'type' => null,
                'size' => null,
            ],
            'type' => $r->device->type ?? null,
            'ismobile' => $r->isMobile ?? null,
            'istv' => null,
            'bits' => null,
        ],
        'client' => [
            'name' => $r->isRobot ? ($r->robot->name ?? null) : ($r->browser->name ?? null),
            'modus' => null,
            'version' => $r->browser->version ?? null,
            'manufacturer' => null,
            'bits' => null,
            'isbot' => $r->isRobot ?? null,
            'type' => null,
        ],
        'platform' => [
            'name' => $r->os->name ?? null,
            'marketingName' => null,
            'version' => $r->os->version ?? null,
            'manufacturer' => null,
            'bits' => null,
        ],
        'engine' => [
            'name' => null,
            'version' => null,
            'manufacturer' => null,
        ],
        'raw' => $r,
    ];

    $output['parse_time'] = $end;
}

$output['memory_used'] = memory_get_peak_usage();

echo json_encode(
    $output,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
);
