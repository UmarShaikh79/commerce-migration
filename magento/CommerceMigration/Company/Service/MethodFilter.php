<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The payment and shipping methods a company may use.
 */
class MethodFilter
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private Member $members;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Account */
    private Account $accounts;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param Account $accounts
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        Member $members,
        Account $accounts,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->members = $members;
        $this->accounts = $accounts;
        $this->scopeConfig = $scopeConfig;
    }

    private const DEFAULTS = 0;
    private const SELECTED = 2;

    /**
     * Tells whether it is allowed.
     *
     * @param string $kind payment or shipping.
     * @param int $customerId
     * @param string $code Method or carrier code.
     * @return bool
     */
    public function isAllowed(string $kind, int $customerId, string $code): bool
    {
        $member = $customerId === 0 ? null : $this->members->find($customerId);
        if ($member === null) {
            return true;
        }

        if ((int) $member['company_id'] === 0) {
            return true;
        }

        $list = $this->listed($kind, (int) $member['company_id']);

        return $list === null || in_array($code, $list, true);
    }

    /**
     * Listed the method filter.
     *
     * @param string $kind
     * @param int $companyId
     * @return string[]|null Null when the company is not limited.
     */
    private function listed(string $kind, int $companyId): ?array
    {
        $row = $this->accounts->methods($kind, $companyId);
        // A company set to use the store settings keeps its old choice stored; it does not count.
        $choice = (int) ($row['use_config_settings'] ?? 0) === 1
            ? self::DEFAULTS
            : (int) ($row['applicable_' . $kind . '_method'] ?? self::DEFAULTS);
        if ($choice === self::SELECTED) {
            return $this->split((string) ($row['available_' . $kind . '_methods'] ?? ''));
        }

        if ($choice !== self::DEFAULTS) {
            return null;
        }

        $path = 'btob/default_b2b_' . $kind . '_methods/';
        if (!$this->scopeConfig->isSetFlag($path . 'applicable_' . $kind . '_methods', ScopeInterface::SCOPE_STORE)) {
            return null;
        }

        $value = $this->scopeConfig->getValue($path . 'available_' . $kind . '_methods', ScopeInterface::SCOPE_STORE);

        return $this->split((string) $value);
    }

    /**
     * Split the method filter.
     *
     * @param string $list
     * @return string[]
     */
    private function split(string $list): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $list)), 'strlen'));
    }
}
