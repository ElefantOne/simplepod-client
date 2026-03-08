<?php

declare(strict_types=1);

namespace SimplepodClient\Simplepod;

use SimplepodClient\Config\Environment;
use SimplepodClient\Exception\ApiException;
use SimplepodClient\Http\HttpClientInterface;
use SimplepodClient\Http\Response;

final class SimplepodClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly Environment $environment,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listInstances(array $filters = []): array
    {
        $url = $this->environment->baseUri() . '/instances/list';
        $query = $this->buildQuery($filters);

        if ($query !== '') {
            $url .= '?' . $query;
        }

        $response = $this->request(
            'GET',
            $url,
            [
                'X-AUTH-TOKEN' => $this->environment->apiKey(),
            ],
        );

        return $this->extractList($response->json(), 'items');
    }

    /**
     * @return array<string, mixed>
     */
    public function createInstance(CreateInstanceRequest $request): array
    {
        $response = $this->request(
            'POST',
            $this->environment->baseUri() . '/instances',
            [
                'X-AUTH-TOKEN' => $this->environment->apiKey(),
            ],
            $request->toArray(),
        );

        /** @var array<string, mixed> $payload */
        $payload = $response->json();

        return $payload;
    }

    public function deleteInstance(string $instanceId): void
    {
        $this->request(
            'DELETE',
            $this->environment->baseUri() . '/instances/' . rawurlencode($instanceId),
            [
                'X-AUTH-TOKEN' => $this->environment->apiKey(),
            ],
        );
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listMarket(array $filters = [], bool $vmMode = false): array
    {
        $filters = ['rentalStatus' => 'active', ...$filters];

        if ($vmMode) {
            $filters['mode'] = 'vm';
        }

        $url = $this->environment->baseUri() . '/instances/market/list';
        $query = $this->buildQuery($filters);

        if ($query !== '') {
            $url .= '?' . $query;
        }

        $response = $this->request(
            'GET',
            $url,
            [
                'X-AUTH-TOKEN' => $this->environment->apiKey(),
            ],
        );

        return $this->extractList($response->json(), 'items');
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function listTemplates(array $filters = []): array
    {
        $url = $this->environment->baseUri() . '/instances/templates/list';
        $query = $this->buildQuery($filters);

        if ($query !== '') {
            $url .= '?' . $query;
        }

        $response = $this->request(
            'GET',
            $url,
            [
                'X-AUTH-TOKEN' => $this->environment->apiKey(),
            ],
        );

        return $this->extractList($response->json(), 'items');
    }

    /**
     * @param array<string, mixed>|list<mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function extractList(array $payload, string $key): array
    {
        if (array_is_list($payload)) {
            /** @var list<array<string, mixed>> $payload */
            return $payload;
        }

        $value = $payload[$key] ?? [];

        if (!is_array($value)) {
            return [];
        }

        /** @var list<array<string, mixed>> $value */
        return array_values(array_filter($value, 'is_array'));
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function buildQuery(array $filters): string
    {
        $normalized = array_filter(
            $filters,
            static fn (mixed $value): bool => $value !== null && $value !== [] && $value !== '',
        );

        return http_build_query($normalized);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed>|null $json
     */
    private function request(string $method, string $url, array $headers, ?array $json = null): Response
    {
        $response = $this->httpClient->request($method, $url, $headers, $json);

        if ($response->statusCode() >= 400) {
            throw new ApiException(
                'Request failed.',
                $response->statusCode(),
                $response->body(),
            );
        }

        return $response;
    }
}
