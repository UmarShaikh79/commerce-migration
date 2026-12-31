<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Convert;

/**
 * What was found in the tables no definition names.
 */
class Detection
{
    /** @var array<string, string[]> Entity table => tables that gain its id. */
    private array $addId = [];

    /** @var array<string, array<string, string>> Entity table => table => column to translate. */
    private array $translate = [];

    /** @var array<string, true> Tables that are settled, taken or left. */
    private array $settled = [];

    /** @var string[] */
    private array $notes = [];

    /** @var string[] */
    private array $blockers = [];

    public function addId(string $entity, string $table, string $reason): void
    {
        $this->addId[$entity][] = $table;
        $this->settled[$table] = true;
        $this->note("Found $table: its row_id gets the id of $entity ($reason)");
    }

    public function translate(string $entity, string $table, string $column, string $reason): void
    {
        $this->translate[$entity][$table] = $column;
        $this->settled[$table] = true;
        $this->note("Found $table.$column: it holds a row_id of $entity ($reason)");
    }

    public function leave(string $table): void
    {
        $this->settled[$table] = true;
    }

    public function has(string $table): bool
    {
        return isset($this->settled[$table]);
    }

    public function note(string $note): void
    {
        $this->notes[] = $note;
    }

    public function block(string $blocker): void
    {
        $this->blockers[] = $blocker;
    }

    /**
     * @return array{add_id: array<string, string[]>, translate: array<string, array<string, string>>}
     */
    public function getDefinitions(): array
    {
        return ['add_id' => $this->addId, 'translate' => $this->translate];
    }

    /**
     * @return string[]
     */
    public function getNotes(): array
    {
        return $this->notes;
    }

    /**
     * @return string[]
     */
    public function getBlockers(): array
    {
        return $this->blockers;
    }
}
