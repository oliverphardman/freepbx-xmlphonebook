<?php

namespace FreePBX\modules\Xmlphonebook;

use FreePBX\modules\Backup as Base;

class Backup extends Base\BackupBase
{
    public function runBackup($id, $transaction)
    {
        $this->addDependency('contactmanager');
        $this->addConfigs(['cacheMinutes' => $this->FreePBX->Xmlphonebook->settings()->cacheMinutes(), 'contactOrder' => $this->FreePBX->Xmlphonebook->settings()->contactOrder()->value, 'rules' => array_map(
            static fn ($rule): array => [
                'network' => (string) $rule->network,
                'description' => $rule->description,
                'groups' => $rule->groupIds,
            ],
            $this->FreePBX->Xmlphonebook->rules()->all(),
        )]);
    }
}
