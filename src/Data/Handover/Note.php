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
 * Something a step saw that needs no answer.
 */
class Note extends AbstractData
{
    private const STEP = 'step';
    private const FOUND = 'found';
    private const FACTS = 'facts';

    public function getStep(): string
    {
        return $this->get(self::STEP) ?? '';
    }

    public function setStep(string $step): self
    {
        $this->set(self::STEP, $step);

        return $this;
    }

    public function getFound(): string
    {
        return $this->get(self::FOUND) ?? '';
    }

    public function setFound(string $found): self
    {
        $this->set(self::FOUND, $found);

        return $this;
    }

    public function getFacts(): array
    {
        return $this->get(self::FACTS) ?? [];
    }

    public function setFacts(array $facts): self
    {
        $this->set(self::FACTS, $facts);

        return $this;
    }
}
