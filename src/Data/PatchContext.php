<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * Everything a validator may look at.
 */
final class PatchContext extends AbstractData
{
    private const ORIGINAL_CODE = 'original_code';
    private const NEW_CODE = 'new_code';
    private const PATCHED_FILE = 'patched_file';

    public function getOriginalCode(): ?string
    {
        return $this->get(self::ORIGINAL_CODE);
    }

    public function setOriginalCode(string $originalCode): self
    {
        $this->set(self::ORIGINAL_CODE, $originalCode);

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

    public function getPatchedFile(): ?string
    {
        return $this->get(self::PATCHED_FILE);
    }

    public function setPatchedFile(string $patchedFile): self
    {
        $this->set(self::PATCHED_FILE, $patchedFile);

        return $this;
    }
}
