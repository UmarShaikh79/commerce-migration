<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * What the model is allowed to say: a status, a reason and replacement text.
 */
final class Proposal extends AbstractData
{
    private const STATUS = 'status';
    private const REASON = 'reason';
    private const NEW_CODE = 'new_code';

    public function getStatus(): ?string
    {
        return $this->get(self::STATUS);
    }

    public function setStatus(string $status): self
    {
        $this->set(self::STATUS, $status);

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->get(self::REASON);
    }

    public function setReason(string $reason): self
    {
        $this->set(self::REASON, $reason);

        return $this;
    }

    public function getNewCode(): ?string
    {
        return $this->get(self::NEW_CODE);
    }

    public function setNewCode(string $newCode): self
    {
        $this->set(self::NEW_CODE, $newCode);

        return $this;
    }
}
