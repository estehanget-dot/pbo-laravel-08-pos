<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

class TestCommand extends Command
{
    protected $signature = 'test {--filter= : Filter test method or class name}';

    protected $description = 'Menjalankan pengujian PHPUnit untuk aplikasi SmartCash POS';

    public function handle(): int
    {
        $phpBinary = (new PhpExecutableFinder())->find(false) ?: PHP_BINARY;
        $command = [$phpBinary, base_path('vendor/phpunit/phpunit/phpunit')];

        if ($filter = $this->option('filter')) {
            $command[] = '--filter';
            $command[] = (string) $filter;
        }

        $env = [
            'APP_ENV' => 'testing',
            'BCRYPT_ROUNDS' => '4',
            'CACHE_STORE' => 'array',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'MAIL_MAILER' => 'array',
            'SESSION_DRIVER' => 'array',
        ];

        $process = new Process($command, base_path(), $env, null, null);
        $process->run(function (string $type, string $buffer): void {
            $this->output->write($buffer);
        });

        return $process->getExitCode() ?? self::FAILURE;
    }
}
