<?php

declare(strict_types=1);

use SimplepodClient\Config\Environment;
use SimplepodClient\Exception\CliException;

return [
    'Environment reads values from provided globals and trims trailing slashes' => static function (): void {
        $environment = Environment::fromGlobals(
            [
                'SIMPLEPOD_API_KEY' => 'env-api-key',
                'SIMPLEPOD_BASE_URI' => 'https://api.example.test///',
            ],
            [],
        );

        test_assert_same('env-api-key', $environment->apiKey());
        test_assert_same('https://api.example.test', $environment->baseUri());
    },
    'Environment falls back to process environment variables' => static function (): void {
        $originalApiKey = getenv('SIMPLEPOD_API_KEY');
        $originalBaseUri = getenv('SIMPLEPOD_BASE_URI');

        putenv('SIMPLEPOD_API_KEY=process-api-key');
        putenv('SIMPLEPOD_BASE_URI=https://api.process.test/');

        try {
            $environment = Environment::fromGlobals([], []);

            test_assert_same('process-api-key', $environment->apiKey());
            test_assert_same('https://api.process.test', $environment->baseUri());
        } finally {
            $originalApiKey === false ? putenv('SIMPLEPOD_API_KEY') : putenv('SIMPLEPOD_API_KEY=' . $originalApiKey);
            $originalBaseUri === false ? putenv('SIMPLEPOD_BASE_URI') : putenv('SIMPLEPOD_BASE_URI=' . $originalBaseUri);
        }
    },
    'Environment throws when the API key is missing' => static function (): void {
        $environment = Environment::fromGlobals([], []);

        test_assert_throws(
            CliException::class,
            static fn (): string => $environment->apiKey(),
            'SIMPLEPOD_API_KEY must be set in the environment.',
        );
    },
];
