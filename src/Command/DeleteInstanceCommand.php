<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Exception\CliException;
use SimplepodClient\Simplepod\SimplepodClient;

final class DeleteInstanceCommand implements CommandInterface
{
    public function __construct(
        private readonly SimplepodClient $client,
    ) {
    }

    public function name(): string
    {
        return 'instances:delete';
    }

    public function description(): string
    {
        return 'Delete an existing SimplePod instance by ID.';
    }

    public function execute(ArgvInput $input, Output $output, Application $application): int
    {
        if ($input->hasFlag('help')) {
            $output->writeln('Usage: bin/simplepod-client instances:delete --id=<instance-id>');

            return 0;
        }

        $instanceId = $input->option('id');

        if ($instanceId === null) {
            throw new CliException('Missing required option --id.');
        }

        $this->client->deleteInstance($instanceId);
        $output->writeln(sprintf('Deleted instance %s.', $instanceId));

        return 0;
    }
}
