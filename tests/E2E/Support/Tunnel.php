<?php

declare(strict_types=1);

namespace SingraWorks\LaravelAsaas\Tests\E2E\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

/**
 * A public HTTPS URL that forwards to a local port, for as long as the
 * test needs it. `cloudflared` quick tunnels need no account; `ngrok` needs
 * its auth token configured once. ASAAS_E2E_TUNNEL picks one by name.
 */
abstract class Tunnel
{
    final public function __construct(protected string $binary) {}

    abstract public static function binary(): string;

    /**
     * Opens the tunnel and returns its public URL, without a trailing slash.
     *
     * @throws RuntimeException when the tunnel is up but no URL shows within the wait
     */
    abstract public function open(int $port, int $seconds = 45): string;

    abstract public function close(): void;

    /**
     * Posts an empty body to a public URL and returns the status, resolving
     * the host through Cloudflare's DNS-over-HTTPS rather than the local
     * resolver. A fresh tunnel's name does not exist for its first seconds,
     * and resolvers such as Docker's cache that answer, so one early local
     * lookup would make the tunnel look dead for minutes.
     *
     * @throws RuntimeException when the name does not resolve yet
     */
    final public static function probe(string $url): int
    {
        $host = (string) parse_url($url, PHP_URL_HOST);

        $answers = Http::timeout(5)
            ->accept('application/dns-json')
            ->get('https://cloudflare-dns.com/dns-query', ['name' => $host, 'type' => 'A'])
            ->json('Answer', []);

        $ip = null;

        foreach (is_array($answers) ? $answers : [] as $answer) {
            if (is_array($answer) && ($answer['type'] ?? null) === 1 && is_string($answer['data'] ?? null)) {
                $ip = $answer['data'];

                break;
            }
        }

        if ($ip === null) {
            throw new RuntimeException($host.' does not resolve yet.');
        }

        return Http::timeout(5)
            ->withOptions(['curl' => [CURLOPT_RESOLVE => [$host.':443:'.$ip]]])
            ->post($url)
            ->status();
    }

    /**
     * The tunnel the machine can run, or null when it has neither binary.
     */
    final public static function available(): ?self
    {
        $wanted = getenv('ASAAS_E2E_TUNNEL');
        $finder = new ExecutableFinder;

        /** @var list<class-string<self>> $candidates */
        $candidates = match ($wanted) {
            'cloudflared' => [Cloudflared::class],
            'ngrok' => [Ngrok::class],
            default => [Cloudflared::class, Ngrok::class],
        };

        foreach ($candidates as $candidate) {
            $binary = $finder->find($candidate::binary());

            if ($binary !== null) {
                return new $candidate($binary);
            }
        }

        return null;
    }
}
