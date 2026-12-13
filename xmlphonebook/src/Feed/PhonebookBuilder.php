<?php

namespace FreePBX\modules\Xmlphonebook\Feed;

interface PhonebookBuilder
{
    /** @param list<int> $groupIds */
    public function build(array $groupIds): string;
}
