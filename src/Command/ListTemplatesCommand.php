<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Console\TableRenderer;
use SimplepodClient\Simplepod\SimplepodClient;
use SimplepodClient\Support\Json;

final class ListTemplatesCommand implements CommandInterface
{
    public function __construct(
        private readonly SimplepodClient $client,
    ) {
    }

    public function name(): string
    {
        return 'templates:list';
    }

    public function description(): string
    {
        return 'List private SimplePod templates.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $this->renderHelp($output);

            return 0;
        }

        $templates = $this->client->listTemplates([
            'itemsPerPage' => $input->nullableIntOption('items-per-page'),
            'page' => $input->nullableIntOption('page'),
            'search' => $input->option('search'),
        ]);

        if ($input->hasFlag('json')) {
            $output->writeln(Json::encode($templates));

            return 0;
        }

        $rows = [];

        foreach ($templates as $template) {
            $rows[] = [
                (string) ($template['id'] ?? ''),
                (string) ($template['imageName'] ?? ''),
                (string) ($template['defaultTag'] ?? ''),
                (string) ($template['categoryName'] ?? ''),
                (string) ($template['diskSize'] ?? ''),
                ($template['isRunSshServerOn'] ?? false) ? 'yes' : 'no',
                ($template['isRunJupyterOn'] ?? false) ? 'yes' : 'no',
            ];
        }

        $output->writeln(
            TableRenderer::render(
                ['ID', 'Image', 'Tag', 'Category', 'Disk GB', 'SSH', 'Jupyter'],
                $rows,
            ),
        );

        return 0;
    }

    private function renderHelp(Output $output): void
    {
        $output->writeln('List private templates');
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/simplepod-client templates:list [options]');
        $output->writeln('');
        $output->writeln('Options:');
        $output->writeln('  --items-per-page=COUNT          Number of items to return.');
        $output->writeln('  --page=NUMBER                   Page number.');
        $output->writeln('  --search=TERM                   Search template names or images.');
        $output->writeln('  --json                          Print raw JSON.');
    }
}
