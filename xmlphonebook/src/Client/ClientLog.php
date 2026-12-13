<?php

namespace FreePBX\modules\Xmlphonebook\Client;

use Closure;
use FreePBX\modules\Xmlphonebook\Storage\KeyValueStore;

final class ClientLog
{
    private const BUCKET = 'clients';

    private const MAX_ENTRIES = 200;

    private const NAME_PATTERN = '/^[A-Za-z0-9 _.:-]{1,64}$/D';

    public function __construct(
        private readonly KeyValueStore $store,
        private readonly Closure $clock,
    ) {
    }

    public function record(string $ip, mixed $name): void
    {
        $name = is_string($name) && preg_match(self::NAME_PATTERN, $name) === 1 ? $name : '';
        $this->store->set(self::BUCKET, "$ip|$name", ['ip' => $ip, 'name' => $name, 'seen' => ($this->clock)()]);
        $this->prune();
    }

    /** @return list<array{ip: string, name: string, seen: int}> most recent first */
    public function recent(): array
    {
        $clients = array_values($this->store->all(self::BUCKET));
        usort($clients, static fn (array $a, array $b): int => $b['seen'] <=> $a['seen']);

        return $clients;
    }

    private function prune(): void
    {
        foreach (array_slice($this->recent(), self::MAX_ENTRIES) as $client) {
            $this->store->delete(self::BUCKET, "{$client['ip']}|{$client['name']}");
        }
    }
}
