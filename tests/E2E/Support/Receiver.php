<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\E2E\Support;

use Illuminate\Support\Facades\Http;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * The package behind PHP's built-in server on a free local port, see
 * `receiver.php`. Events its listener receives land in `$eventsFile`, and
 * the inbox rows in the SQLite file `$databaseFile`.
 */
final class Receiver
{
    public readonly int $port;

    public readonly string $eventsFile;

    public readonly string $databaseFile;

    private ?Process $process = null;

    public function __construct(
        private readonly string $apiKey,
        public readonly string $webhookToken,
    ) {
        $this->port = $this->freePort();
        $this->eventsFile = tempnam(sys_get_temp_dir(), 'asaas-e2e-events-');
        $this->databaseFile = tempnam(sys_get_temp_dir(), 'asaas-e2e-database-');
    }

    /**
     * @throws RuntimeException when the server is not answering within the wait
     */
    public function start(int $seconds = 15): void
    {
        $this->process = new Process(
            [PHP_BINARY, '-S', '127.0.0.1:'.$this->port, __DIR__.'/receiver.php'],
            env: [
                'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
                'APP_URL' => 'http://127.0.0.1:'.$this->port,
                'CACHE_STORE' => 'array',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $this->databaseFile,
                'QUEUE_CONNECTION' => 'sync',
                'ASAAS_API_KEY' => $this->apiKey,
                'ASAAS_WEBHOOK_TOKEN' => $this->webhookToken,
                'ASAAS_E2E_EVENTS' => $this->eventsFile,
            ],
        );
        $this->process->setTimeout(null);
        $this->process->start();

        $deadline = microtime(true) + $seconds;

        do {
            usleep(200_000);

            try {
                if (Http::timeout(2)->post('http://127.0.0.1:'.$this->port.'/asaas/webhook')->status() === 401) {
                    return;
                }
            } catch (Throwable) {
                // not up yet
            }
        } while ($this->process->isRunning() && microtime(true) < $deadline);

        $output = $this->process->getErrorOutput();
        $this->stop();

        throw new RuntimeException('The receiver did not come up within '.$seconds." seconds.\n".$output);
    }

    /**
     * The events accepted so far, oldest first.
     *
     * @return list<array{id: string, event: string, account: ?string, payload: array<string, mixed>}>
     */
    public function events(): array
    {
        $lines = file($this->eventsFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        /** @var list<array{id: string, event: string, account: ?string, payload: array<string, mixed>}> */
        return array_map(static fn (string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR), $lines === false ? [] : $lines);
    }

    /**
     * The inbox rows so far, keyed by Asaas event id.
     *
     * @return array<string, array{event: string, status: string, attempts: int}>
     */
    public function stored(): array
    {
        $rows = new PDO('sqlite:'.$this->databaseFile)
            ->query('select event_id, event, status, attempts from asaas_received_webhooks')
            ?->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stored = [];

        foreach ($rows as $row) {
            $stored[(string) $row['event_id']] = ['event' => (string) $row['event'], 'status' => (string) $row['status'], 'attempts' => (int) $row['attempts']];
        }

        return $stored;
    }

    public function stop(): void
    {
        $this->process?->stop(5);
        $this->process = null;

        foreach ([$this->eventsFile, $this->databaseFile] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');

        if ($socket === false) {
            throw new RuntimeException('No free local port.');
        }

        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) mb_substr((string) $name, mb_strrpos((string) $name, ':') + 1);
    }
}
