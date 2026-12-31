<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Build;

use CommerceMigration\Data\AbstractData;

/**
 * What one build did, step by step.
 */
final class BuildResult extends AbstractData
{
    private const COPIED = 'copied';
    private const SKIPPED = 'skipped';
    private const ADDED = 'added';
    private const DISABLED = 'disabled';
    private const NEEDS = 'needs';
    private const BLOCKERS = 'blockers';
    private const MISSING_CLASSES = 'missing_classes';
    private const COMPILED = 'compiled';
    private const STOPPED_AT = 'stopped_at';
    private const OUTPUT = 'output';
    private const RENAMED = 'renamed';
    private const FIXED = 'fixed';
    private const SWITCHED_OFF = 'switched_off';
    private const BY_MODEL = 'by_model';
    private const UNFIXED = 'unfixed';
    private const THEMES = 'themes';
    private const THEME_BLOCKERS = 'theme_blockers';
    private const DEPLOYED = 'deployed';

    /**
     * @return string[]
     */
    public function getCopied(): array
    {
        return $this->get(self::COPIED) ?? [];
    }

    /**
     * @param string[] $copied
     * @return self
     */
    public function setCopied(array $copied): self
    {
        $this->set(self::COPIED, $copied);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getSkipped(): array
    {
        return $this->get(self::SKIPPED) ?? [];
    }

    /**
     * @param string[] $skipped
     * @return self
     */
    public function setSkipped(array $skipped): self
    {
        $this->set(self::SKIPPED, $skipped);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getAdded(): array
    {
        return $this->get(self::ADDED) ?? [];
    }

    /**
     * @param string[] $added
     * @return self
     */
    public function setAdded(array $added): self
    {
        $this->set(self::ADDED, $added);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getDisabled(): array
    {
        return $this->get(self::DISABLED) ?? [];
    }

    /**
     * @param string[] $disabled
     * @return self
     */
    public function setDisabled(array $disabled): self
    {
        $this->set(self::DISABLED, $disabled);

        return $this;
    }

    /**
     * @return Reference[]
     */
    public function getNeeds(): array
    {
        return $this->get(self::NEEDS) ?? [];
    }

    /**
     * @param Reference[] $needs
     * @return self
     */
    public function setNeeds(array $needs): self
    {
        $this->set(self::NEEDS, $needs);

        return $this;
    }

    /**
     * @return Reference[]
     */
    public function getBlockers(): array
    {
        return $this->get(self::BLOCKERS) ?? [];
    }

    /**
     * @param Reference[] $blockers
     * @return self
     */
    public function setBlockers(array $blockers): self
    {
        $this->set(self::BLOCKERS, $blockers);

        return $this;
    }

    /**
     * @return Reference[]
     */
    public function getMissingClasses(): array
    {
        return $this->get(self::MISSING_CLASSES) ?? [];
    }

    /**
     * @param Reference[] $missingClasses
     * @return self
     */
    public function setMissingClasses(array $missingClasses): self
    {
        $this->set(self::MISSING_CLASSES, $missingClasses);

        return $this;
    }

    /**
     * @return bool
     */
    public function getCompiled(): bool
    {
        return $this->get(self::COMPILED) ?? false;
    }

    /**
     * @param bool $compiled
     * @return self
     */
    public function setCompiled(bool $compiled): self
    {
        $this->set(self::COMPILED, $compiled);

        return $this;
    }

    /**
     * @return string
     */
    public function getStoppedAt(): string
    {
        return $this->get(self::STOPPED_AT) ?? '';
    }

    /**
     * @param string $stoppedAt
     * @return self
     */
    public function setStoppedAt(string $stoppedAt): self
    {
        $this->set(self::STOPPED_AT, $stoppedAt);

        return $this;
    }

    /**
     * @return string
     */
    public function getOutput(): string
    {
        return $this->get(self::OUTPUT) ?? '';
    }

    /**
     * @param string $output
     * @return self
     */
    public function setOutput(string $output): self
    {
        $this->set(self::OUTPUT, $output);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getRenamed(): array
    {
        return $this->get(self::RENAMED) ?? [];
    }

    /**
     * @param string[] $renamed
     * @return self
     */
    public function setRenamed(array $renamed): self
    {
        $this->set(self::RENAMED, $renamed);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getFixed(): array
    {
        return $this->get(self::FIXED) ?? [];
    }

    /**
     * @param string[] $fixed
     * @return self
     */
    public function setFixed(array $fixed): self
    {
        $this->set(self::FIXED, $fixed);

        return $this;
    }

    /**
     * @return string
     */
    public function getUnfixed(): string
    {
        return $this->get(self::UNFIXED) ?? '';
    }

    /**
     * @param string $unfixed
     * @return self
     */
    public function setUnfixed(string $unfixed): self
    {
        $this->set(self::UNFIXED, $unfixed);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getThemes(): array
    {
        return $this->get(self::THEMES) ?? [];
    }

    /**
     * @param string[] $themes
     * @return self
     */
    public function setThemes(array $themes): self
    {
        $this->set(self::THEMES, $themes);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getThemeBlockers(): array
    {
        return $this->get(self::THEME_BLOCKERS) ?? [];
    }

    /**
     * @param string[] $themeBlockers
     * @return self
     */
    public function setThemeBlockers(array $themeBlockers): self
    {
        $this->set(self::THEME_BLOCKERS, $themeBlockers);

        return $this;
    }

    /**
     * @return bool
     */
    public function getDeployed(): bool
    {
        return $this->get(self::DEPLOYED) ?? false;
    }

    /**
     * @param bool $deployed
     * @return self
     */
    public function setDeployed(bool $deployed): self
    {
        $this->set(self::DEPLOYED, $deployed);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getByModel(): array
    {
        return $this->get(self::BY_MODEL) ?? [];
    }

    /**
     * @param string[] $byModel Files the model fixed, which --max-fixes counts.
     * @return self
     */
    public function setByModel(array $byModel): self
    {
        $this->set(self::BY_MODEL, $byModel);

        return $this;
    }

    /**
     * @return array<string, string> Module name to why it could not stay on.
     */
    public function getSwitchedOff(): array
    {
        return $this->get(self::SWITCHED_OFF) ?? [];
    }

    /**
     * @param array<string, string> $switchedOff
     * @return self
     */
    public function setSwitchedOff(array $switchedOff): self
    {
        $this->set(self::SWITCHED_OFF, $switchedOff);

        return $this;
    }
}
