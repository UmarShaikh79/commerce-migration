<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Handover;

use CommerceMigration\Data\AbstractData;

/**
 * The hand-over record of one migration.
 */
class Record extends AbstractData
{
    private const QUESTIONS = 'questions';
    private const NOTES = 'notes';

    public function getQuestions(): array
    {
        return $this->get(self::QUESTIONS) ?? [];
    }

    public function setQuestions(array $questions): self
    {
        $this->set(self::QUESTIONS, $questions);

        return $this;
    }

    public function getNotes(): array
    {
        return $this->get(self::NOTES) ?? [];
    }

    public function setNotes(array $notes): self
    {
        $this->set(self::NOTES, $notes);

        return $this;
    }
}
