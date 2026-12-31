<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Observer;

use CommerceMigration\AdminRoleLimits\Service\CategoryGuard;
use CommerceMigration\AdminRoleLimits\Service\CurrentScope;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Checks catalog category move before for a limited admin.
 */
class MoveCategory implements ObserverInterface
{
    /** @var CurrentScope */
    private CurrentScope $scope;

    /** @var CategoryGuard */
    private CategoryGuard $categories;

    /**
     * Constructor.
     *
     * @param CurrentScope $scope
     * @param CategoryGuard $categories
     */
    public function __construct(
        CurrentScope $scope,
        CategoryGuard $categories
    ) {
        $this->scope = $scope;
        $this->categories = $categories;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $scope = $this->scope->get();
        $category = $observer->getEvent()->getData('category');
        $this->categories->beforeRemove($scope, (int) $category->getId());
        $parentId = (int) $observer->getEvent()->getData('parent')->getId();
        $this->categories->beforeRemove($scope, $parentId);
    }
}
