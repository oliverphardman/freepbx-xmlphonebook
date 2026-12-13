<?php

namespace FreePBX\modules\Xmlphonebook\Client;

use Closure;
use FreePBX\modules\Xmlphonebook\Storage\KeyValueStore;

final class ClientLog
{
    private const BUCKET = 'clients';

    private const MAX_ENTRIES = 200;

    public function __construct(
        private readonly KeyValueStore $store,
        private readonly Closure $clock,
    ) {
    }

    public function record(string $ip): void
    {
        $this->store->set(self::BUCKET, $ip, ['ip' => $ip, 'seen' => ($this->clock)()]);
        $this->prune();
    }

    /** @return list<array{ip: string, seen: int}> most recent first */
    public function recent(): array
    {
        $clients = array_values($this->store->all(self::BUCKET));
        usort($clients, static fn (array $a, array $b): int => $b['seen'] <=> $a['seen']);

        return $clients;
    }

    private function prune(): void
    {
        foreach (array_slice($this->recent(), self::MAX_ENTRIES) as $client) {
            $this->store->delete(self::BUCKET, $client['ip']);
        }
    }
}
