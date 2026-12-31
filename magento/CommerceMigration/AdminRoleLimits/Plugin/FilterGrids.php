<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Plugin;

use CommerceMigration\AdminRoleLimits\Service\AccessRule;
use CommerceMigration\AdminRoleLimits\Service\ScopeService;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\View\Element\UiComponent\DataProvider\CollectionFactory;

/**
 * Keeps a limited admin's grids to their websites.
 */
class FilterGrids
{
    /** @var \Magento\Backend\Model\Auth\Session */
    private Session $session;

    /** @var \CommerceMigration\AdminRoleLimits\Service\ScopeService */
    private ScopeService $scopes;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ScopeService $scopes
     */
    public function __construct(
        Session $session,
        ScopeService $scopes
    ) {
        $this->session = $session;
        $this->scopes = $scopes;
    }

    /**
     * Filter the rows of a listing.
     *
     * @param CollectionFactory $subject
     * @param mixed $collection
     * @param string $requestName
     * @return mixed
     */
    public function afterGetReport(CollectionFactory $subject, $collection, $requestName)
    {
        $user = $this->session->getUser();
        if ($user === null) {
            return $collection;
        }

        $scope = $this->scopes->forUser((int) $user->getId());
        if (!$scope->isLimited()) {
            return $collection;
        }

        $listing = preg_replace('/_data_source$/', '', (string) $requestName);
        $column = AccessRule::LISTINGS[$listing] ?? '';
        if ($column === '') {
            $collection->getSelect()->where('1 = 0');

            return $collection;
        }

        // Admin notifications hold no website data.
        if ($column === 'none') {
            return $collection;
        }

        // Pages and blocks shown on every store view stay visible.
        if ($column === 'cms_store') {
            $collection->addStoreFilter($scope->getStoreIds() ?: [-1], true);

            return $collection;
        }

        $ids = $column === 'store_id' ? $scope->getStoreIds() : $scope->getWebsiteIds();
        $collection->addFieldToFilter($column, ['in' => $ids === [] ? [-1] : $ids]);

        return $collection;
    }
}
