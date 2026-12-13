<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use Closure;
use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Client\ClientLog;
use Throwable;

final class FeedController
{
    /** @param Closure(FeedRequest): PhonebookBuilder $phonebooks */
    public function __construct(
        private readonly AccessPolicy $policy,
        private readonly Closure $phonebooks,
        private readonly ClientLog $clients,
        private readonly Closure $log,
    ) {
    }

    public function handle(string $clientIp, FeedRequest $request): Response
    {
        try {
            $groupIds = $this->policy->groupIdsFor($clientIp);
            if ($groupIds === []) {
                return Response::error(403, 'Forbidden');
            }
            $this->record($clientIp, $request->phone);

            return Response::xml(($this->phonebooks)($request)->build($groupIds));
        } catch (Throwable $error) {
            ($this->log)("xmlphonebook: could not build the phone book for $clientIp: {$error->getMessage()}");

            return Response::error(500, 'The phone book is unavailable. See the server log.');
        }
    }

    private function record(string $clientIp, mixed $phone): void
    {
        try {
            $this->clients->record($clientIp, $phone);
        } catch (Throwable $error) {
            ($this->log)("xmlphonebook: could not record the request from $clientIp: {$error->getMessage()}");
        }
    }
}
