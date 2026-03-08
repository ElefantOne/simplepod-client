<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Console\TableRenderer;
use SimplepodClient\Simplepod\SimplepodClient;
use SimplepodClient\Support\Json;

final class ListMarketCommand implements CommandInterface
{
    public function __construct(
        private readonly SimplepodClient $client,
    ) {
    }

    public function name(): string
    {
        return 'market:list';
    }

    public function description(): string
    {
        return 'List rentable SimplePod market offers.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $gpuCount = $input->nullableIntOption('gpu-count');
        $offers = $this->client->listMarket(
            [
                'region' => $input->option('region'),
                'gpuModel' => $input->option('gpu-model'),
                'gpuCount[gte]' => $gpuCount,
                'gpuCount[lte]' => $gpuCount,
                'pricePerGpu[lte]' => $input->nullableIntOption('price-per-gpu-max'),
                'cpuCoreCount[gte]' => $input->nullableIntOption('min-cpu-cores'),
                'systemMemory[gte]' => $input->nullableIntOption('min-system-memory'),
                'gpuMemorySize[gte]' => $input->nullableIntOption('min-gpu-memory'),
                'order[pricePerGpu]' => $input->option('order-price'),
            ],
            $input->option('mode') === 'vm',
        );

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($offers));

            return 0;
        }

        $rows = [];

        foreach ($offers as $offer) {
            $rows[] = [
                (string) ($offer['id'] ?? ''),
                (string) ($offer['gpuModel'] ?? ''),
                (string) ($offer['gpuCount'] ?? ''),
                (string) ($offer['gpuMemorySize'] ?? ''),
                (string) ($offer['pricePerGpu'] ?? ''),
                (string) ($offer['sla'] ?? ''),
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'GPU', 'Count', 'GPU Mem MB', 'Price/GPU', 'SLA'],
                $rows,
            ),
        );

        return 0;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('List market offers');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/simplepod-client market:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --gpu-model=MODEL              Filter by GPU model, for example "RTX 4090".');
        $output->writeln('  --gpu-count=COUNT              Exact GPU count.');
        $output->writeln('  --price-per-gpu-max=PRICE      Maximum hourly price per GPU.');
        $output->writeln('  --region=REGION                World, Asia, Europe, North America, Oceania, South America.');
        $output->writeln('  --min-cpu-cores=COUNT          Minimum CPU core count.');
        $output->writeln('  --min-system-memory=MB         Minimum system memory in MB.');
        $output->writeln('  --min-gpu-memory=MB            Minimum GPU memory in MB.');
        $output->writeln('  --order-price=asc|desc         Sort by price per GPU.');
        $output->writeln('  --mode=vm                      List VPS offers instead of Docker offers.');
        $output->writeln('  --json                         Print raw JSON.');
    }
}
