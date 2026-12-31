<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * setup:upgrade cannot create a key whose name is already taken by a different one. Commerce has such keys, for
 * example the wishlist one, which it keeps non unique. They are replaced first, when the rows allow it.
 */
class KeyPreparer
{
    /**
     * @param ConvertDatabase $database The duplicate being upgraded.
     * @param array<string, TableKey[]> $schema Open Source keys per table.
     * @param callable $say
     * @return void
     * @throws UpgradeException
     */
    public function execute(ConvertDatabase $database, array $schema, callable $say): void
    {
        $changes = [];
        $blocked = [];
        foreach ($schema as $table => $keys) {
            if (!$database->hasTable($table)) {
                continue;
            }

            $present = [];
            foreach ($database->indexes($table) as $index) {
                $present[$index->getName()] = $index;
            }

            foreach ($keys as $key) {
                $name = $key->getType() === TableKey::PRIMARY ? 'PRIMARY' : $key->getName();
                if (!$this->clashes($key, $present[$name] ?? null)) {
                    continue;
                }

                // A column an older version does not have yet comes with setup:upgrade, and so does its key.
                if (array_diff($key->getColumns(), array_keys($database->columns($table))) !== []) {
                    continue;
                }

                if ($this->hasDuplicates($database, $key)) {
                    $blocked[] = "$table: rows would break the unique key $name";
                    continue;
                }

                $changes[$table][] = $this->replacement($database, $key, $name);
                $say("Replacing the key $table.$name with the Open Source one.");
            }
        }

        if ($blocked !== []) {
            throw new UpgradeException(implode("\n", $blocked));
        }

        foreach ($changes as $table => $statements) {
            $database->execute('ALTER TABLE ' . $database->name($table) . ' ' . implode(', ', $statements));
        }
    }

    /**
     * setup:upgrade converts one table at a time, and fails once the two sides of a text foreign key differ.
     * Such keys are removed first. Only keys a module declares, because setup:upgrade creates those again.
     *
     * @param ConvertDatabase $database The duplicate being upgraded.
     * @param array<string, TableKey[]> $declared Keys of the added modules per table.
     * @param callable $say
     * @return void
     */
    public function dropTextKeys(ConvertDatabase $database, array $declared, callable $say): void
    {
        $names = [];
        foreach ($declared as $table => $keys) {
            foreach ($keys as $key) {
                if ($key->getType() === TableKey::FOREIGN) {
                    $names[$table . '.' . $key->getName()] = [$table, $key->getName()];
                }
            }
        }

        foreach ($database->textForeignKeys() as $found) {
            if (!isset($names[$found])) {
                continue;
            }

            [$table, $name] = $names[$found];
            $say("Removing the key $found, so that the upgrade can create it again.");
            $database->execute('ALTER TABLE ' . $database->name($table) . ' DROP FOREIGN KEY ' . $database->name($name));
        }
    }

    private function clashes(TableKey $wanted, ?TableKey $present): bool
    {
        if ($wanted->getType() === TableKey::FOREIGN || $present === null) {
            return false;
        }

        if ($wanted->getColumns() !== $present->getColumns()) {
            return true;
        }

        return $this->isUnique($wanted) !== $this->isUnique($present);
    }

    private function isUnique(TableKey $key): bool
    {
        return in_array($key->getType(), [TableKey::PRIMARY, TableKey::UNIQUE], true);
    }

    private function hasDuplicates(ConvertDatabase $database, TableKey $key): bool
    {
        if (!$this->isUnique($key)) {
            return false;
        }

        $columns = implode(', ', array_map([$database, 'name'], $key->getColumns()));
        $isFilled = fn (string $column): string => $database->name($column) . ' IS NOT NULL';
        $filled = implode(' AND ', array_map($isFilled, $key->getColumns()));

        return $database->value(
            "SELECT COUNT(*) FROM (SELECT $columns FROM {$database->name($key->getTable())} WHERE $filled"
            . " GROUP BY $columns HAVING COUNT(*) > 1) d"
        ) !== '0';
    }

    private function replacement(ConvertDatabase $database, TableKey $key, string $name): string
    {
        $columns = implode(', ', array_map([$database, 'name'], $key->getColumns()));

        return match ($key->getType()) {
            TableKey::PRIMARY => "DROP PRIMARY KEY, ADD PRIMARY KEY ($columns)",
            TableKey::UNIQUE => "DROP KEY {$database->name($name)}, ADD UNIQUE KEY {$database->name($name)} ($columns)",
            default => "DROP KEY {$database->name($name)}, ADD KEY {$database->name($name)} ($columns)",
        };
    }
}
