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

use Composer\InstalledVersions;
use DeviceDetector\Cache\PSR16Bridge;
use DeviceDetector\DeviceDetector;
use Psr\SimpleCache\CacheInterface;

ini_set('memory_limit', '-1');
ini_set('max_execution_time', '-1');

$uaPos       = array_search('--ua', $argv, strict: true);
$hasUa       = false;
$agentString = '';

if ($uaPos !== false) {
    $hasUa = true;

    $agentString = $argv[2];
}

require_once __DIR__ . '/../vendor/autoload.php';

$cache = new class () implements CacheInterface {
    /**
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return null;
    }

    /**
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function set(string $key, mixed $value, DateInterval | int | null $ttl = null): bool
    {
        return false;
    }

    /**
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function delete(string $key): bool
    {
        return false;
    }

    /** @throws void */
    public function clear(): bool
    {
        return false;
    }

    /**
     * @param iterable<string> $keys a list of keys that can be obtained in a single operation
     *
     * @return iterable<mixed>
     *
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        return [];
    }

    /**
     * @param iterable<string, mixed> $values a list of key => value pairs for a multiple-set operation
     *
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function setMultiple(iterable $values, DateInterval | int | null $ttl = null): bool
    {
        return false;
    }

    /**
     * @param iterable<string> $keys a list of string-based keys to be deleted
     *
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function deleteMultiple(iterable $keys): bool
    {
        return false;
    }

    /**
     * @throws void
     *
     * @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter.UnusedParameter
     */
    public function has(string $key): bool
    {
        return false;
    }
};

$start = microtime(as_float: true);
$dd    = new DeviceDetector('Test String');
$dd->setCache(new PSR16Bridge($cache));
$dd->parse();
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
    'version' => InstalledVersions::getPrettyVersion('matomo/device-detector'),
    'last_updated' => $lastUpdate('matomo/device-detector'),
];

if ($hasUa) {
    $dd->setUserAgent($agentString);

    $start = microtime(as_float: true);
    $dd->parse();

    $clientInfo = $dd->getClient();
    $osInfo     = $dd->getOs();
    $model      = $dd->getModel();
    $brand      = $dd->getBrandName();
    $device     = $dd->getDeviceName();
    $isMobile   = $dd->isMobile();
    $isBot      = $dd->isBot();
    $botInfo    = $dd->getBot();

    $end = microtime(as_float: true) - $start;

    $output['result']['parsed'] = [
        'device' => [
            'architecture' => null,
            'deviceName' => $model ?? null,
            'marketingName' => null,
            'manufacturer' => null,
            'brand' => $brand ?? null,
            'dualOrientation' => null,
            'simCount' => null,
            'display' => [
                'width' => null,
                'height' => null,
                'touch' => null,
                'type' => null,
                'size' => null,
            ],
            'type' => $device ?? null,
            'ismobile' => $isMobile,
            'istv' => null,
            'bits' => null,
        ],
        'client' => [
            'name' => $isBot ? ($botInfo['name'] ?? null) : ($clientInfo['name'] ?? null),
            'modus' => null,
            'version' => $isBot ? null : ($clientInfo['version'] ?? null),
            'manufacturer' => null,
            'bits' => null,
            'isbot' => $isBot,
            'type' => $isBot ? ($botInfo['category'] ?? null) : ($clientInfo['type'] ?? null),
        ],
        'platform' => [
            'name' => $osInfo['name'] ?? null,
            'marketingName' => null,
            'version' => $osInfo['version'] ?? null,
            'manufacturer' => null,
            'bits' => null,
        ],
        'engine' => [
            'name' => $isBot ? null : ($clientInfo['engine'] ?? null),
            'version' => $isBot ? null : ($clientInfo['engine_version'] ?? null),
            'manufacturer' => null,
        ],
        'raw' => null,
    ];

    $output['parse_time'] = $end;
}

$output['memory_used'] = memory_get_peak_usage();

echo json_encode(
    $output,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
);
