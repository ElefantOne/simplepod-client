<?php

declare(strict_types=1);

use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Exception\CliException;

return [
    'ArgvInput parses the command, flags, repeated options, and defaults' => static function (): void {
        $input = new ArgvInput([
            'bin/simplepod-client',
            'instances:list',
            '--status=running',
            '--tag=alpha',
            '--tag=beta',
            '--all',
        ]);

        test_assert_same('instances:list', $input->command());
        test_assert_true($input->hasFlag('all'));
        test_assert_same('running', $input->option('status'));
        test_assert_same('fallback', $input->option('missing', 'fallback'));
        test_assert_same(['alpha', 'beta'], $input->options('tag'));
    },
    'ArgvInput converts integer, boolean, csv, and nullable options' => static function (): void {
        $input = new ArgvInput([
            'bin/simplepod-client',
            'instances:create',
            '--gpuCount=3',
            '--interruptible=yes',
            '--countryCodes= US,DE ,, CA ',
        ]);

        test_assert_same(3, $input->intOption('gpuCount', 1));
        test_assert_same(3, $input->nullableIntOption('gpuCount'));
        test_assert_same(true, $input->boolOption('interruptible'));
        test_assert_same(['US', 'DE', 'CA'], $input->csvOption('countryCodes'));
        test_assert_same(['fallback'], $input->csvOption('missing', ['fallback']));
        test_assert_null($input->boolOption('supportPublicIp'));
        test_assert_null($input->nullableIntOption('minVCPUPerGPU'));
    },
    'ArgvInput rejects unexpected positional arguments' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/simplepod-client',
                'instances:list',
                'extra-argument',
            ]),
            'Unexpected argument "extra-argument".',
        );
    },
    'ArgvInput rejects invalid integers and booleans' => static function (): void {
        $input = new ArgvInput([
            'bin/simplepod-client',
            'instances:create',
            '--gpuCount=three',
            '--interruptible=maybe',
        ]);

        test_assert_throws(
            CliException::class,
            static fn (): int => $input->nullableIntOption('gpuCount'),
            'Option --gpuCount expects an integer',
        );

        test_assert_throws(
            CliException::class,
            static fn (): ?bool => $input->boolOption('interruptible'),
            'Option --interruptible expects a boolean',
        );
    },
    'ArgvInput rejects empty option names' => static function (): void {
        test_assert_throws(
            CliException::class,
            static fn (): ArgvInput => new ArgvInput([
                'bin/simplepod-client',
                '--=value',
            ]),
            'Encountered an empty option name.',
        );
    },
];
