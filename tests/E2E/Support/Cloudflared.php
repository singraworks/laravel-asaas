<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\E2E\Support;

use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * A Cloudflare quick tunnel: `cloudflared tunnel --url …` prints a
 * `*.trycloudflare.com` URL early, and "Registered tunnel connection" once
 * traffic can flow; the URL is handed out only after the second.
 */
final class Cloudflared extends Tunnel
{
    private ?Process $process = null;

    public static function binary(): string
    {
        return 'cloudflared';
    }

    public function open(int $port, int $seconds = 45): string
    {
        $this->process = new Process([$this->binary, 'tunnel', '--no-autoupdate', '--url', 'http://127.0.0.1:'.$port]);
        $this->process->setTimeout(null);
        $this->process->start();

        $deadline = microtime(true) + $seconds;

        do {
            usleep(250_000);

            $log = $this->process->getOutput().$this->process->getErrorOutput();

            if (str_contains($log, 'Registered tunnel connection') && preg_match('#https://[a-z0-9-]+\.trycloudflare\.com#', $log, $match) === 1) {
                return $match[0];
            }
        } while ($this->process->isRunning() && microtime(true) < $deadline);

        $this->close();

        throw new RuntimeException('cloudflared registered no tunnel connection within '.$seconds.' seconds.');
    }

    public function close(): void
    {
        $this->process?->stop(5);
        $this->process = null;
    }
}
