<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

use Closure;
use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Contact\ContactSource;
use Throwable;

final class PhotoController
{
    public function __construct(
        private readonly AccessPolicy $policy,
        private readonly ContactSource $contacts,
        private readonly Closure $log,
    ) {
    }

    public function handle(string $clientIp, int $photoId): Response
    {
        try {
            $groupIds = $this->policy->groupIdsFor($clientIp);
            if ($groupIds === []) {
                return Response::error(403, 'Forbidden');
            }
            $photo = $this->contacts->photo($photoId, $groupIds);

            return $photo === null ? Response::error(404, 'No such photo') : Response::png($photo);
        } catch (Throwable $error) {
            ($this->log)("xmlphonebook: could not serve a photo to $clientIp: {$error->getMessage()}");

            return Response::error(500, 'The photo is unavailable. See the server log.');
        }
    }
}
