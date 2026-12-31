<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Verify;

use CommerceMigration\Data\AbstractData;

/**
 * What one layer of verification found.
 */
final class CheckResult extends AbstractData
{
    private const NAME = 'name';
    private const SUMMARY = 'summary';
    private const FAILURES = 'failures';
    private const WARNINGS = 'warnings';
    private const ACCEPTED = 'accepted';
    private const HASHES = 'hashes';

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->get(self::NAME);
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->set(self::NAME, $name);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getSummary(): ?string
    {
        return $this->get(self::SUMMARY);
    }

    /**
     * @param string $summary
     * @return self
     */
    public function setSummary(string $summary): self
    {
        $this->set(self::SUMMARY, $summary);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getFailures(): array
    {
        return $this->get(self::FAILURES) ?? [];
    }

    /**
     * @param string[] $failures
     * @return self
     */
    public function setFailures(array $failures): self
    {
        $this->set(self::FAILURES, $failures);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getWarnings(): array
    {
        return $this->get(self::WARNINGS) ?? [];
    }

    /**
     * @param string[] $warnings
     * @return self
     */
    public function setWarnings(array $warnings): self
    {
        $this->set(self::WARNINGS, $warnings);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getAccepted(): array
    {
        return $this->get(self::ACCEPTED) ?? [];
    }

    /**
     * @param string[] $accepted
     * @return self
     */
    public function setAccepted(array $accepted): self
    {
        $this->set(self::ACCEPTED, $accepted);

        return $this;
    }

    /**
     * @return TableHash[]
     */
    public function getHashes(): array
    {
        return $this->get(self::HASHES) ?? [];
    }

    /**
     * @param TableHash[] $hashes
     * @return self
     */
    public function setHashes(array $hashes): self
    {
        $this->set(self::HASHES, $hashes);

        return $this;
    }
}
