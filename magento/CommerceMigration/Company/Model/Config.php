<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;

/**
 * What this project decided. The migration tool writes it from the project's migration/company.yaml.
 */
class Config
{
    public const STATUSES = 'commerce_migration_company/settings/statuses';
    public const FALLBACK_ROLE = 'commerce_migration_company/settings/fallback_role';

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    public const ACTIVE = 'btob/website_configuration/company_active';
    public const REGISTRATION = 'company/general/allow_company_registration';

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param Json $json
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Json $json
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->json = $json;
    }

    /**
     * The project's own statuses.
     *
     * @return array<int, array<string, mixed>> Value => label, can_login, can_order.
     */
    public function getStatuses(?int $websiteId = null): array
    {
        $value = (string) $this->scopeConfig->getValue(
            self::STATUSES,
            ScopeInterface::SCOPE_WEBSITE,
            $websiteId
        );
        if ($value === '') {
            return [];
        }

        return (array) $this->json->unserialize($value);
    }

    /**
     * Role name for a member who was given none; empty allows such a member nothing.
     *
     * @return string
     */
    public function getFallbackRole(): string
    {
        return (string) $this->scopeConfig->getValue(self::FALLBACK_ROLE);
    }

    /**
     * Whether company accounts are switched on.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->scopeConfig->isSetFlag(self::ACTIVE, ScopeInterface::SCOPE_STORE);
    }

    /**
     * Whether visitors may ask for a company account.
     *
     * @return bool
     */
    public function isRegistrationAllowed(): bool
    {
        return $this->isActive()
            && $this->scopeConfig->isSetFlag(self::REGISTRATION, ScopeInterface::SCOPE_STORE);
    }
}
