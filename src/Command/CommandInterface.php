<?php

declare(strict_types=1);

namespace SimplepodClient\Command;

use SimplepodClient\Application;
use SimplepodClient\Console\ArgvInput;
use SimplepodClient\Console\Output;

interface CommandInterface
{
    public function name(): string;

    public function description(): string;

    public function execute(ArgvInput $input, Output $output, Application $application): int;
}
