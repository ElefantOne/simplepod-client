<?php

declare(strict_types=1);

use SimplepodClient\Exception\CliException;
use SimplepodClient\Support\Json;

return [
    'Json::decode returns associative arrays for objects' => static function (): void {
        test_assert_same(
            ['name' => 'trainer', 'gpuCount' => 2],
            Json::decode('{"name":"trainer","gpuCount":2}'),
        );
    },
    'Json::decode returns lists for arrays' => static function (): void {
        test_assert_same(['GPU', 'CPU'], Json::decode('["GPU","CPU"]'));
    },
    'Json::decode rejects invalid JSON' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): array => Json::decode('{"name":'),
            'Failed to decode JSON:',
        );
    },
    'Json::decode rejects scalar payloads' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): array => Json::decode('"scalar"'),
            'Expected a JSON object or array.',
        );
    },
    'Json::encode pretty-prints JSON without escaping slashes' => static function (): void {
        $encoded = Json::encode([
            'url' => 'https://simplepod.ai',
            'enabled' => true,
        ]);

        $expected = implode(PHP_EOL, [
            '{',
            '    "url": "https://simplepod.ai",',
            '    "enabled": true',
            '}',
        ]);

        test_assert_same($expected, $encoded);
    },
    'Json::encode rejects unsupported values' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): string => Json::encode(['value' => INF]),
            'Failed to encode JSON:',
        );
    },
];
