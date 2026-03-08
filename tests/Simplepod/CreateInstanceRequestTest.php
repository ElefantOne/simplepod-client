<?php

declare(strict_types=1);

use SimplepodClient\Simplepod\CreateInstanceRequest;

return [
    'CreateInstanceRequest::fromArray normalizes types and optional keys' => static function (): void {
        $request = CreateInstanceRequest::fromArray([
            'instanceMarket' => '/instances/market/42',
            'instanceTemplate' => '/instances/templates/38',
            'gpuCount' => '2',
            'startScript' => 'echo ready',
            'envVariables' => [
                ['name' => 'TOKEN', 'value' => 123],
                ['name' => 'MODE', 'value' => 'test'],
                ['name' => 'SKIP'],
                'invalid',
            ],
        ]);

        test_assert_same('/instances/market/42', $request->instanceMarket);
        test_assert_same('/instances/templates/38', $request->instanceTemplate);
        test_assert_same(2, $request->gpuCount);
        test_assert_same('echo ready', $request->startScript);
        test_assert_same(
            [
                ['name' => 'TOKEN', 'value' => '123'],
                ['name' => 'MODE', 'value' => 'test'],
            ],
            $request->envVariables,
        );
    },
    'CreateInstanceRequest::toArray omits empty optional fields and maps API field names' => static function (): void {
        $request = new CreateInstanceRequest(
            instanceMarket: '/instances/market/42',
            instanceTemplate: '/instances/templates/38',
            gpuCount: 2,
            startScript: 'echo hello',
            envVariables: [['name' => 'TOKEN', 'value' => 'secret']],
        );

        test_assert_same([
            'instanceMarket' => '/instances/market/42',
            'instanceTemplate' => '/instances/templates/38',
            'gpuCount' => 2,
            'startScript' => 'echo hello',
            'envVariables' => [['name' => 'TOKEN', 'value' => 'secret']],
        ], $request->toArray());
    },
    'CreateInstanceRequest::toArray keeps the payload minimal when optionals are empty' => static function (): void {
        $request = new CreateInstanceRequest(
            instanceMarket: '/instances/market/1',
            instanceTemplate: '/instances/templates/2',
        );

        test_assert_same([
            'instanceMarket' => '/instances/market/1',
            'instanceTemplate' => '/instances/templates/2',
            'gpuCount' => 1,
        ], $request->toArray());
    },
];
