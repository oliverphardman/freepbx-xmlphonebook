<?php

namespace FreePBX\modules\Xmlphonebook;

use FreePBX\modules\Backup as Base;
use FreePBX\modules\Xmlphonebook\Access\AccessRule;

class Restore extends Base\RestoreBase
{
    public function runRestore()
    {
        $this->FreePBX->Xmlphonebook->settings()->setCacheMinutes($this->getConfigs()['cacheMinutes'] ?? 0);
        $this->FreePBX->Xmlphonebook->settings()->setContactOrder($this->getConfigs()['contactOrder'] ?? 'display_name');
        $repository = $this->FreePBX->Xmlphonebook->rules();
        $repository->replaceAll(array_map(
            static fn (array $rule): AccessRule => AccessRule::create(
                null,
                $rule['network'],
                $rule['description'],
                $rule['groups'],
            ),
            $this->getConfigs()['rules'] ?? [],
        ));
    }
}
