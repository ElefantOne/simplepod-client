<?php

declare(strict_types=1);

namespace SimplepodClient;

use SimplepodClient\Command\CommandInterface;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;
use SimplepodClient\Exception\ApiException;
use SimplepodClient\Exception\CliException;
use Throwable;

final class Application
{
    /**
     * @var array<string, CommandInterface>
     */
    private array $commands = [];

    /**
     * @param iterable<CommandInterface> $commands
     */
    public function __construct(
        iterable $commands,
        private readonly string $name,
    ) {
        foreach ($commands as $command) {
            $this->commands[$command->name()] = $command;
        }
    }

    public function run(ArgvInput $input, Output $output): int
    {
        $commandName = $input->command() ?? 'help';
        $command = $this->commands[$commandName] ?? null;

        if ($command === null) {
            $output->writeln(sprintf('Unknown command "%s".', $commandName), Output::STDERR);
            $output->writeln('', Output::STDERR);

            return $this->renderHelp($output, 1);
        }

        try {
            return $command->execute($input, $output, $this);
        } catch (CliException $exception) {
            $output->writeln('Error: ' . $exception->getMessage(), Output::STDERR);

            return 1;
        } catch (ApiException $exception) {
            $output->writeln(
                sprintf(
                    'SimplePod API error (%d): %s',
                    $exception->statusCode(),
                    $exception->getMessage(),
                ),
                Output::STDERR,
            );

            if ($exception->responseBody() !== '') {
                $output->writeln($exception->responseBody(), Output::STDERR);
            }

            return 1;
        } catch (Throwable $exception) {
            $output->writeln('Unexpected error: ' . $exception->getMessage(), Output::STDERR);

            return 1;
        }
    }

    /**
     * @return list<CommandInterface>
     */
    public function commands(): array
    {
        $commands = array_values($this->commands);

        usort(
            $commands,
            static fn (CommandInterface $left, CommandInterface $right): int => strcmp($left->name(), $right->name()),
        );

        return $commands;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function renderHelp(Output $output, int $exitCode = 0): int
    {
        $output->writeln($this->name);
        $output->writeln('');
        $output->writeln('Usage:');
        $output->writeln('  bin/simplepod-client <command> [options]');
        $output->writeln('');
        $output->writeln('Commands:');

        foreach ($this->commands() as $command) {
            $output->writeln(sprintf('  %-18s %s', $command->name(), $command->description()));
        }

        $output->writeln('');
        $output->writeln('Environment:');
        $output->writeln('  SIMPLEPOD_API_KEY           Required API key.');
        $output->writeln('  SIMPLEPOD_BASE_URI          Optional, defaults to https://api.simplepod.ai.');

        return $exitCode;
    }
}
