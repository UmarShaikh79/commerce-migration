<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Plugin;

use CommerceMigration\AdminRoleLimits\Service\ScopeService;
use Magento\Backend\Model\Auth\Session;
use Magento\Catalog\Ui\DataProvider\Product\ProductDataProvider;

/**
 * Shows a limited administrator only the products of their websites.
 */
class FilterProductGrid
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
     * Runs before getData().
     *
     * @param ProductDataProvider $subject
     * @return null
     */
    public function beforeGetData(ProductDataProvider $subject)
    {
        $user = $this->session->getUser();
        if ($user === null) {
            return null;
        }

        if ($subject->getCollection()->isLoaded()) {
            return null;
        }

        $scope = $this->scopes->forUser((int) $user->getId());
        if ($scope->isLimited()) {
            $subject->getCollection()->addWebsiteFilter($scope->getWebsiteIds() ?: [-1]);
        }

        return null;
    }
}
