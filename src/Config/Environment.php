<?php

declare(strict_types=1);

namespace SimplepodClient\Config;

use SimplepodClient\Exception\CliException;

final class Environment
{
    private const DEFAULT_BASE_URI = 'https://api.simplepod.ai';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUri,
    ) {
    }

    /**
     * @param array<string, mixed> $env
     * @param array<string, mixed> $server
     */
    public static function fromGlobals(array $env, array $server): self
    {
        return new self(
            apiKey: self::read('SIMPLEPOD_API_KEY', $env, $server) ?? '',
            baseUri: rtrim(
                self::read('SIMPLEPOD_BASE_URI', $env, $server) ?? self::DEFAULT_BASE_URI,
                '/',
            ),
        );
    }

    public function apiKey(): string
    {
        if ($this->apiKey === '') {
            throw new CliException('SIMPLEPOD_API_KEY must be set in the environment.');
        }

        return $this->apiKey;
    }

    public function baseUri(): string
    {
        return $this->baseUri;
    }

    /**
     * @param array<string, mixed> $env
     * @param array<string, mixed> $server
     */
    private static function read(string $key, array $env, array $server): ?string
    {
        $value = $env[$key] ?? $server[$key] ?? getenv($key);

        return is_string($value) ? $value : null;
    }
}
