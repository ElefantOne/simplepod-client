<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Console\TableRenderer;
use SimplepodClient\Simplepod\SimplepodClient;
use SimplepodClient\Support\Json;

final class ListInstancesCommand implements CommandInterface
{
    public function __construct(
        private readonly SimplepodClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:list';
    }

    public function description(): string
    {
        return 'List existing SimplePod instances.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $instances = $this->client->listInstances([
            'itemsPerPage' => $input->nullableIntOption('items-per-page'),
            'page' => $input->nullableIntOption('page'),
            'search' => $input->option('search'),
        ]);

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($instances));

            return 0;
        }

        $rows = [];

        foreach ($instances as $instance) {
            $gpuModel = trim((string) ($instance['gpuModel'] ?? ''));
            $gpuCount = (string) ($instance['gpuCount'] ?? '');
            $gpuLabel = $gpuModel;

            if ($gpuModel !== '' && $gpuCount !== '') {
                $gpuLabel .= ' x' . $gpuCount;
            } elseif ($gpuLabel === '' && $gpuCount !== '') {
                $gpuLabel = 'x' . $gpuCount;
            }

            $rows[] = [
                (string) ($instance['id'] ?? ''),
                (string) ($instance['hashId'] ?? ''),
                (string) ($instance['name'] ?? ''),
                (string) ($instance['status'] ?? ''),
                $gpuLabel,
                (string) ($instance['pricePerGpu'] ?? ''),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'Support ID', 'Name', 'Status', 'GPU', 'Price/GPU'],
                $rows,
            ),
        );

        return 0;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('List instances');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/simplepod-client instances:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --items-per-page=COUNT          Number of items to return.');
        $output->writeln('  --page=NUMBER                   Page number.');
        $output->writeln('  --search=TERM                   Search by name or related text.');
        $output->writeln('  --json                          Print raw JSON.');
    }
}
