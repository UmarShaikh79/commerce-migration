<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\CompanyUsers;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Members;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;

/**
 * Who may ask for, see and act on quotes: company roles and the company structure.
 */
class AccessService
{
    public const VIEW = 'Magento_NegotiableQuote::view_quotes';
    public const MANAGE = 'Magento_NegotiableQuote::manage';
    public const CHECKOUT = 'Magento_NegotiableQuote::checkout';
    public const VIEW_SUBORDINATES = 'Magento_NegotiableQuote::view_quotes_sub';

    /** @var Config */
    private Config $config;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var Members */
    private Members $members;

    /** @var CompanyUsers */
    private CompanyUsers $users;

    /** @var PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Quotes $quotes
     * @param Members $members
     * @param CompanyUsers $users
     * @param PermissionCheckerInterface $permissions
     * @param SubtreeService $subtree
     */
    public function __construct(
        Config $config,
        Quotes $quotes,
        Members $members,
        CompanyUsers $users,
        PermissionCheckerInterface $permissions,
        SubtreeService $subtree
    ) {
        $this->config = $config;
        $this->quotes = $quotes;
        $this->members = $members;
        $this->users = $users;
        $this->permissions = $permissions;
        $this->subtree = $subtree;
    }

    /**
     * Whether the customer may turn a cart into a quote.
     *
     * @param int $customerId
     * @param int $storeId
     * @return bool
     */
    public function mayRequest(int $customerId, int $storeId): bool
    {
        if ($customerId === 0) {
            return false;
        }

        if (!$this->config->isEnabled($storeId)) {
            return false;
        }

        $companyId = $this->members->of($customerId)->getCompanyId();
        if ($companyId === 0) {
            return false;
        }

        if (!$this->quotes->isCompanyEnabled($companyId)) {
            return false;
        }

        return $this->permissions->isAllowed($customerId, self::MANAGE);
    }

    /**
     * Whose quotes the customer sees.
     *
     * @param int $customerId
     * @return int[]
     */
    public function visibleCustomerIds(int $customerId): array
    {
        $member = $this->members->of($customerId);
        if ($member->getCompanyId() === 0) {
            return [$customerId];
        }

        if ($member->isAdmin()) {
            return $this->users->ids($member->getCompanyId());
        }

        if (!$this->permissions->isAllowed($customerId, self::VIEW)) {
            return [];
        }

        if (!$this->permissions->isAllowed($customerId, self::VIEW_SUBORDINATES)) {
            return [$customerId];
        }

        return array_values(array_unique(array_merge([$customerId], $this->subtree->userIds($customerId))));
    }

    /**
     * A quote the customer may read.
     *
     * @param int $quoteId
     * @param int $customerId
     * @return array<string, mixed>
     * @throws QuoteException
     */
    public function visibleQuote(int $quoteId, int $customerId): array
    {
        $quote = $this->quotes->find($quoteId);
        if ($quote === []) {
            throw new QuoteException(__('There is no such quote.'));
        }

        if (!in_array((int) $quote['customer_id'], $this->visibleCustomerIds($customerId), true)) {
            throw new QuoteException(__('There is no such quote.'));
        }

        return $quote;
    }

    /**
     * Whether the customer may act on a quote with this permission; only the one who asked for it acts.
     *
     * @param array<string,mixed> $quote
     * @param int $customerId
     * @param string $resource
     * @return bool
     */
    public function mayAct(array $quote, int $customerId, string $resource): bool
    {
        if ((int) $quote['customer_id'] !== $customerId) {
            return false;
        }

        if ($this->members->of($customerId)->getCompanyId() !== (int) $quote['company_id']) {
            return false;
        }

        return $this->permissions->isAllowed($customerId, $resource);
    }
}
