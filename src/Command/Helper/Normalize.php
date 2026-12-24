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

namespace UserAgentParserComparison\Command\Helper;

use Override;
use Symfony\Component\Console\Helper\Helper;
use UaDataMapper\InputMapper;

use function is_array;

final class Normalize extends Helper
{
    private readonly InputMapper $inputMapper;

    /** @throws void */
    public function __construct()
    {
        $this->inputMapper = new InputMapper();
    }

    /** @throws void */
    #[Override]
    public function getName(): string
    {
        return 'normalize';
    }

    /**
     * @param array<string, mixed> $parsed
     *
     * @return array<string, mixed>
     *
     * @throws void
     */
    public function normalize(array $parsed): array
    {
        if (isset($parsed['device']['deviceName']) && is_array($parsed['device']['deviceName'])) {
            $parsed['device']['deviceName'] = $parsed['device']['deviceName']['model'] ?? null;
        }

        $deviceType = $this->inputMapper->mapDeviceType($parsed['device']['type'] ?? null)->getType();
        $clientType = $this->inputMapper->mapBrowserType($parsed['client']['type'] ?? null)->getType();

        if ($deviceType === 'unknown') {
            $deviceType = null;
        }

        if ($clientType === 'unknown') {
            $clientType = null;
        }

        return [
            'device' => [
                'architecture' => $parsed['device']['architecture'] ?? null,
                'brand' => $this->inputMapper->mapDeviceBrandName($parsed['device']['brand'] ?? null),
                'deviceName' => $this->inputMapper->mapDeviceName(
                    $parsed['device']['deviceName'] ?? null,
                ),
                'display' => [
                    'height' => $parsed['device']['display']['height'] ?? null,
                    'size' => $parsed['device']['display']['size'] ?? null,
                    'touch' => $parsed['device']['display']['touch'] ?? null,
                    'width' => $parsed['device']['display']['width'] ?? null,
                ],
                'dualOrientation' => $parsed['device']['dualOrientation'] ?? null,
                'manufacturer' => $this->inputMapper->mapDeviceMaker(
                    $parsed['device']['manufacturer'] ?? '',
                ),
                'marketingName' => $this->inputMapper->mapDeviceMarketingName(
                    $parsed['device']['marketingName'] ?? null,
                ),
                'simCount' => $parsed['device']['simCount'] ?? null,
                'type' => $deviceType,
                'bits' => $parsed['device']['bits'] ?? null,
                'ismobile' => $parsed['device']['ismobile'] ?? null,
            ],
            'client' => [
                'bits' => $parsed['client']['bits'] ?? null,
                'manufacturer' => $this->inputMapper->mapBrowserMaker(
                    $parsed['client']['manufacturer'] ?? '',
                ),
                'modus' => $parsed['client']['modus'] ?? null,
                'name' => $this->inputMapper->mapBrowserName($parsed['client']['name']),
                'type' => $clientType,
                'version' => $this->inputMapper->mapBrowserVersion(
                    (string) ($parsed['client']['version'] ?? ''),
                )->getVersion(),
            ],
            'platform' => [
                'bits' => $parsed['platform']['bits'] ?? null,
                'manufacturer' => $this->inputMapper->mapOsMaker(
                    $parsed['platform']['manufacturer'] ?? '',
                ),
                'marketingName' => $parsed['platform']['marketingName'] ?? null,
                'name' => $this->inputMapper->mapOsName($parsed['platform']['name']),
                'version' => $this->inputMapper->mapOsVersion(
                    (string) ($parsed['platform']['version'] ?? ''),
                    $parsed['platform']['name'],
                )->getVersion(),
            ],
            'engine' => [
                'manufacturer' => $this->inputMapper->mapEngineMaker(
                    $parsed['engine']['manufacturer'] ?? '',
                ),
                'name' => $this->inputMapper->mapEngineName($parsed['engine']['name'] ?? null),
                'version' => $this->inputMapper->mapEngineVersion(
                    (string) $parsed['engine']['version'],
                )->getVersion(),
            ],
        ];
    }
}
