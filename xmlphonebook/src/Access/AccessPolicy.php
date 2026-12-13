<?php

namespace FreePBX\modules\Xmlphonebook\Access;

final class AccessPolicy
{
    public function __construct(private readonly RuleRepository $rules)
    {
    }

    /** @return list<int> */
    public function groupIdsFor(string $ip): array
    {
        $groupIds = [];
        foreach ($this->rules->all() as $rule) {
            if ($rule->network->contains($ip)) {
                array_push($groupIds, ...$rule->groupIds);
            }
        }

        return array_values(array_unique($groupIds));
    }
}
