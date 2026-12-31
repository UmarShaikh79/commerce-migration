<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Upgrade;

use CommerceMigration\Data\AbstractData;

/**
 * What a project decided about its companies.
 */
final class CompanySettings extends AbstractData
{
    private const STATUSES = 'statuses';
    private const WEBSITES = 'websites';
    private const FALLBACK_ROLE = 'fallback_role';

    /**
     * @return array<int, array{label: string, can_login: bool, can_order: bool}>
     */
    public function getStatuses(): array
    {
        return $this->get(self::STATUSES) ?? [];
    }

    /**
     * Sets the project's own statuses.
     */
    public function setStatuses(array $statuses): self
    {
        $this->set(self::STATUSES, $statuses);

        return $this;
    }

    /**
     * Null when the project has not decided, empty when such a member is allowed nothing.
     */
    public function getFallbackRole(): ?string
    {
        return $this->get(self::FALLBACK_ROLE);
    }

    /**
     * Sets the role of a member who was given none.
     */
    public function setFallbackRole(?string $role): self
    {
        $this->set(self::FALLBACK_ROLE, $role);

        return $this;
    }

    /**
     * To array.
     */
    public function toArray(): array
    {
        return [self::STATUSES => $this->getStatuses(), self::FALLBACK_ROLE => $this->getFallbackRole()];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>> Website code => status => what differs there.
     */
    public function getWebsiteStatuses(): array
    {
        return $this->get(self::WEBSITES) ?? [];
    }

    /**
     * Sets what single websites change about the statuses.
     *
     * @param array<string, array<int, array<string, mixed>>> $websites
     * @return self
     */
    public function setWebsiteStatuses(array $websites): self
    {
        $this->set(self::WEBSITES, $websites);

        return $this;
    }
}
