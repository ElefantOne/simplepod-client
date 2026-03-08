<?php

declare(strict_types=1);

namespace SimplepodClient\Simplepod;

final class CreateInstanceRequest
{
    /**
     * @param list<array{name: string, value: string}> $envVariables
     */
    public function __construct(
        public readonly string $instanceMarket,
        public readonly string $instanceTemplate,
        public readonly int $gpuCount = 1,
        public readonly ?string $startScript = null,
        public readonly array $envVariables = [],
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            instanceMarket: (string) ($payload['instanceMarket'] ?? ''),
            instanceTemplate: (string) ($payload['instanceTemplate'] ?? ''),
            gpuCount: (int) ($payload['gpuCount'] ?? 1),
            startScript: isset($payload['startScript']) ? (string) $payload['startScript'] : null,
            envVariables: self::envVariables($payload['envVariables'] ?? []),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'instanceMarket' => $this->instanceMarket,
            'instanceTemplate' => $this->instanceTemplate,
            'gpuCount' => $this->gpuCount,
        ];

        if ($this->startScript !== null && $this->startScript !== '') {
            $payload['startScript'] = $this->startScript;
        }

        if ($this->envVariables !== []) {
            $payload['envVariables'] = $this->envVariables;
        }

        return $payload;
    }

    /**
     * @param mixed $value
     * @return list<array{name: string, value: string}>
     */
    private static function envVariables(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $result = [];

        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $name = $item['name'] ?? null;
            $entryValue = $item['value'] ?? null;

            if ($name === null || $entryValue === null) {
                continue;
            }

            $result[] = [
                'name' => (string) $name,
                'value' => (string) $entryValue,
            ];
        }

        return $result;
    }
}
