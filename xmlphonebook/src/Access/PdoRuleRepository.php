<?php

namespace FreePBX\modules\Xmlphonebook\Access;

use PDO;
use Throwable;

final class PdoRuleRepository implements RuleRepository
{
    private const SELECT = 'SELECT id, network, description, group_ids FROM xmlphonebook_rules';

    public function __construct(private readonly PDO $database)
    {
    }

    public function all(): array
    {
        $statement = $this->database->prepare(self::SELECT . ' ORDER BY id');
        $statement->execute();

        return array_map($this->hydrate(...), $statement->fetchAll(PDO::FETCH_ASSOC));
    }

    public function find(int $id): ?AccessRule
    {
        $statement = $this->database->prepare(self::SELECT . ' WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $this->hydrate($row);
    }

    public function save(AccessRule $rule): void
    {
        $values = [(string) $rule->network, $rule->description, json_encode($rule->groupIds, JSON_THROW_ON_ERROR)];
        $sql = 'INSERT INTO xmlphonebook_rules (network, description, group_ids) VALUES (?, ?, ?)';
        if ($rule->id !== null) {
            $sql = 'UPDATE xmlphonebook_rules SET network = ?, description = ?, group_ids = ? WHERE id = ?';
            $values[] = $rule->id;
        }
        $this->database->prepare($sql)->execute($values);
    }

    public function delete(int $id): void
    {
        $this->database->prepare('DELETE FROM xmlphonebook_rules WHERE id = ?')->execute([$id]);
    }

    public function replaceAll(array $rules): void
    {
        $this->database->beginTransaction();
        try {
            $this->database->prepare('DELETE FROM xmlphonebook_rules')->execute();
            foreach ($rules as $rule) {
                $this->save(AccessRule::create(null, (string) $rule->network, $rule->description, $rule->groupIds));
            }
            $this->database->commit();
        } catch (Throwable $error) {
            $this->database->rollBack();
            throw $error;
        }
    }

    private function hydrate(array $row): AccessRule
    {
        return AccessRule::create(
            (int) $row['id'],
            $row['network'],
            $row['description'],
            json_decode($row['group_ids'], true, flags: JSON_THROW_ON_ERROR),
        );
    }
}
