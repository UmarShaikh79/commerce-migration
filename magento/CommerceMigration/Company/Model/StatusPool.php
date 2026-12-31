<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

/**
 * The statuses a company can have and what each allows. An unknown status allows nothing.
 */
class StatusPool
{
    /** @var array<int, array<string, mixed>> Declared in di.xml, the standard ones. */
    private array $standard;

    private Config $config;

    /**
     * @param Config $config
     * @param array<int, array<string, mixed>> $statuses
     */
    public function __construct(
        Config $config,
        array $statuses = []
    ) {
        $this->config = $config;
        $this->standard = $statuses;
    }

    /**
     * Get labels.
     *
     * @return array<int, string> Value => label.
     */
    public function getLabels(): array
    {
        return array_map(static fn (array $status): string => (string) $status['label'], $this->statuses());
    }

    /**
     * Is known.
     *
     * @param int $status
     * @return bool
     */
    public function isKnown(int $status): bool
    {
        return isset($this->statuses()[$status]);
    }

    /**
     * Can login.
     *
     * @param int $status
     * @return bool
     */
    public function canLogin(int $status, ?int $websiteId = null): bool
    {
        return !empty($this->statuses($websiteId)[$status]['can_login']);
    }

    /**
     * Can order.
     *
     * @param int $status
     * @return bool
     */
    public function canOrder(int $status, ?int $websiteId = null): bool
    {
        return !empty($this->statuses($websiteId)[$status]['can_order']);
    }

    /**
     * The standard statuses, the project's own and what one website changes about them.
     *
     * @param int|null $websiteId Null for the website of the request.
     * @return array<int, array<string, mixed>>
     */
    private function statuses(?int $websiteId = null): array
    {
        return array_replace($this->standard, $this->config->getStatuses($websiteId));
    }
}
