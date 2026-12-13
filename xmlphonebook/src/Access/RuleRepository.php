<?php

namespace FreePBX\modules\Xmlphonebook\Access;

interface RuleRepository
{
    /** @return list<AccessRule> */
    public function all(): array;

    public function find(int $id): ?AccessRule;

    public function save(AccessRule $rule): void;

    public function delete(int $id): void;

    /** @param list<AccessRule> $rules */
    public function replaceAll(array $rules): void;
}
