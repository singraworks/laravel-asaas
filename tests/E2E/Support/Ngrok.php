<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\E2E\Support;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * An ngrok tunnel: `ngrok http …` with JSON logging reports the public URL
 * in its "started tunnel" line. Needs `ngrok config add-authtoken` once.
 */
final class Ngrok extends Tunnel
{
    private ?Process $process = null;

    public static function binary(): string
    {
        return 'ngrok';
    }

    public function open(int $port, int $seconds = 45): string
    {
        $this->process = new Process([$this->binary, 'http', (string) $port, '--log=stdout', '--log-format=json']);
        $this->process->setTimeout(null);
        $this->process->start();

        $deadline = microtime(true) + $seconds;

        do {
            usleep(250_000);

            if (preg_match('#"url":"(https://[^"]+)"#', $this->process->getOutput(), $match) === 1) {
                return $match[1];
            }
        } while ($this->process->isRunning() && microtime(true) < $deadline);

        $this->close();

        throw new RuntimeException('ngrok gave no public URL within '.$seconds.' seconds.');
    }

    public function close(): void
    {
        $this->process?->stop(5);
        $this->process = null;
    }
}
