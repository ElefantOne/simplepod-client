<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Exception\CliException;
use SimplepodClient\Simplepod\CreateInstanceRequest;
use SimplepodClient\Simplepod\SimplepodClient;
use SimplepodClient\Support\Json;

final class CreateInstanceCommand implements CommandInterface
{
    public function __construct(
        private readonly SimplepodClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:create';
    }

    public function description(): string
    {
        return 'Create a new SimplePod Docker instance.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $request = $this->createRequest($input);
        $instance = $this->client->createInstance($request);

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($instance));

            return 0;
        }

        $output->writeln('Instance create request submitted.');

        if ($instance !== []) {
            $output->writeln(sprintf('ID: %s', (string) ($instance['id'] ?? 'unknown')));

            if (array_key_exists('name', $instance)) {
                $output->writeln(sprintf('Name: %s', (string) $instance['name']));
            }

            if (array_key_exists('status', $instance)) {
                $output->writeln(sprintf('Status: %s', (string) $instance['status']));
            }
        }

        return 0;
    }

    private function createRequest(ArgvInput $input): CreateInstanceRequest
    {
        $payloadPath = $input->option('payload');

        if ($payloadPath !== null) {
            if (!is_file($payloadPath)) {
                throw new CliException(sprintf('Payload file "%s" does not exist.', $payloadPath));
            }

            $contents = file_get_contents($payloadPath);

            if ($contents === false) {
                throw new CliException(sprintf('Failed to read payload file "%s".', $payloadPath));
            }

            /** @var array<string, mixed> $payload */
            $payload = Json::decode($contents);

            $request = CreateInstanceRequest::fromArray($payload);
            $this->assertRequest($request);

            return $request;
        }

        $marketId = $input->option('market-id');
        $templateId = $input->option('template-id');

        if ($marketId === null || $templateId === null) {
            throw new CliException(
                'Either provide --payload=/path/to/file.json or set --market-id and --template-id.',
            );
        }

        $envVariables = [];

        foreach ($input->options('env') as $entry) {
            [$key, $value] = $this->splitKeyValue($entry, '--env');
            $envVariables[] = ['name' => $key, 'value' => $value];
        }

        $request = new CreateInstanceRequest(
            instanceMarket: $this->marketIri($marketId),
            instanceTemplate: $this->templateIri($templateId),
            gpuCount: $input->intOption('gpu-count', 1),
            startScript: $input->option('start-script'),
            envVariables: $envVariables,
        );

        $this->assertRequest($request);

        return $request;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitKeyValue(string $input, string $optionName): array
    {
        $parts = explode('=', $input, 2);

        if (count($parts) !== 2 || $parts[0] === '') {
            throw new CliException(sprintf('%s expects KEY=VALUE, got "%s".', $optionName, $input));
        }

        return [$parts[0], $parts[1]];
    }

    private function marketIri(string $value): string
    {
        if (str_starts_with($value, '/instances/market/')) {
            return $value;
        }

        return '/instances/market/' . $value;
    }

    private function templateIri(string $value): string
    {
        if (str_starts_with($value, '/instances/templates/') || str_starts_with($value, '/instances/global-templates/')) {
            return $value;
        }

        return '/instances/templates/' . $value;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('Create a new instance');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/simplepod-client instances:create --payload=examples/create-instance.json');
        $output->writeln('  bin/simplepod-client instances:create --market-id=123 --template-id=38 [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --payload=FILE              Load the full request payload from a JSON file.');
        $output->writeln('  --market-id=ID              Instance market ID or full IRI.');
        $output->writeln('  --template-id=ID            Private or global template ID or full IRI.');
        $output->writeln('  --gpu-count=COUNT           GPU count. Default: 1.');
        $output->writeln('  --start-script=SCRIPT       Optional startup bash script.');
        $output->writeln('  --env=KEY=VALUE             Repeatable environment variable.');
        $output->writeln('  --json                      Print the raw JSON response.');
    }

    private function assertRequest(CreateInstanceRequest $request): void
    {
        if ($request->instanceMarket === '') {
            throw new CliException('The request must include instanceMarket.');
        }

        if ($request->instanceTemplate === '') {
            throw new CliException('The request must include instanceTemplate.');
        }

        if ($request->gpuCount < 1) {
            throw new CliException('The request must include gpuCount >= 1.');
        }
    }
}
