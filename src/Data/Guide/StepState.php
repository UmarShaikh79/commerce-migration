<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Guide;

use CommerceMigration\Data\AbstractData;

/**
 * Where one step of a migration stands.
 */
class StepState extends AbstractData
{
    private const KEY = 'key';
    private const TITLE = 'title';
    private const STATE = 'state';
    private const NOTE = 'note';

    public function getKey(): string
    {
        return $this->get(self::KEY) ?? '';
    }

    public function setKey(string $key): self
    {
        $this->set(self::KEY, $key);

        return $this;
    }

    public function getTitle(): string
    {
        return $this->get(self::TITLE) ?? '';
    }

    public function setTitle(string $title): self
    {
        $this->set(self::TITLE, $title);

        return $this;
    }

    public function getState(): string
    {
        return $this->get(self::STATE) ?? '';
    }

    public function setState(string $state): self
    {
        $this->set(self::STATE, $state);

        return $this;
    }

    public function getNote(): string
    {
        return $this->get(self::NOTE) ?? '';
    }

    public function setNote(string $note): self
    {
        $this->set(self::NOTE, $note);

        return $this;
    }
}
