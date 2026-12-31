<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Assess;

use CommerceMigration\Data\AbstractData;

/**
 * The parts of a project that assessment reads.
 */
final class Project extends AbstractData
{
    private const ROOT = 'root';
    private const PACKAGES = 'packages';
    private const PATCHES = 'patches';

    /**
     * @return string|null
     */
    public function getRoot(): ?string
    {
        return $this->get(self::ROOT);
    }

    /**
     * @param string $root
     * @return self
     */
    public function setRoot(string $root): self
    {
        $this->set(self::ROOT, $root);

        return $this;
    }

    /**
     * @return Package[]|null
     */
    public function getPackages(): ?array
    {
        return $this->get(self::PACKAGES);
    }

    /**
     * @param Package[] $packages
     * @return self
     */
    public function setPackages(array $packages): self
    {
        $this->set(self::PACKAGES, $packages);

        return $this;
    }

    /**
     * @return PatchDeclaration[]|null
     */
    public function getPatches(): ?array
    {
        return $this->get(self::PATCHES);
    }

    /**
     * @param PatchDeclaration[] $patches
     * @return self
     */
    public function setPatches(array $patches): self
    {
        $this->set(self::PATCHES, $patches);

        return $this;
    }
}
