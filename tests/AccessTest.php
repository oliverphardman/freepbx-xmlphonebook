<?php

use FreePBX\modules\Xmlphonebook\Access\AccessPolicy;
use FreePBX\modules\Xmlphonebook\Access\AccessRule;
use FreePBX\modules\Xmlphonebook\Access\PdoRuleRepository;
use PHPUnit\Framework\TestCase;

final class AccessTest extends TestCase
{
    private PDO $database;
    private PdoRuleRepository $repository;

    protected function setUp(): void
    {
        $this->database = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->database->exec('CREATE TABLE xmlphonebook_rules (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            network TEXT NOT NULL,
            description TEXT NOT NULL,
            group_ids TEXT NOT NULL
        )');
        $this->repository = new PdoRuleRepository($this->database);
    }

    public function testSavesUpdatesAndDeletes(): void
    {
        $this->repository->save(AccessRule::create(null, '10.20.0.50', 'Desk', ['1', '1', '3']));
        [$saved] = $this->repository->all();
        self::assertSame([1, 3], $saved->groupIds);

        $this->repository->save(AccessRule::create($saved->id, '10.20.0.51', 'Moved', [3]));
        self::assertSame('10.20.0.51', (string) $this->repository->find($saved->id)->network);
        self::assertCount(1, $this->repository->all());

        $this->repository->delete($saved->id);
        self::assertNull($this->repository->find($saved->id));
    }

    public function testReplaceAllSwapsEveryRule(): void
    {
        $this->repository->save(AccessRule::create(null, '10.0.0.1', '', [1]));
        $this->repository->replaceAll([AccessRule::create(null, '10.0.0.2', '', [2])]);

        self::assertSame(['10.0.0.2'], array_map(fn ($rule) => (string) $rule->network, $this->repository->all()));
    }

    public function testReplaceAllRollsBackOnFailure(): void
    {
        $this->repository->save(AccessRule::create(null, '10.0.0.1', '', [1]));

        $this->database->exec("CREATE TRIGGER reject BEFORE INSERT ON xmlphonebook_rules
            BEGIN SELECT RAISE(ABORT, 'rejected'); END");

        try {
            $this->repository->replaceAll([AccessRule::create(null, '10.0.0.2', '', [2])]);
            self::fail('Expected the replacement to fail.');
        } catch (PDOException) {
            self::assertSame('10.0.0.1', (string) $this->repository->all()[0]->network);
        }
    }

    public function testPolicyCombinesMatchingRulesOnly(): void
    {
        $this->repository->save(AccessRule::create(null, '10.20.0.50', '', [1, 3]));
        $this->repository->save(AccessRule::create(null, '10.20.0.0/24', '', [3, 4]));
        $this->repository->save(AccessRule::create(null, '10.30.0.0/16', '', [9]));
        $policy = new AccessPolicy($this->repository);

        self::assertSame([1, 3, 4], $policy->groupIdsFor('10.20.0.50'));
        self::assertSame([], $policy->groupIdsFor('172.16.0.1'));
    }

    public function testRuleNeedsAGroup(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AccessRule::create(null, '10.0.0.1', '', []);
    }

    public function testRuleLimitsDescriptionLength(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AccessRule::create(null, '10.0.0.1', str_repeat('a', 101), [1]);
    }
}
