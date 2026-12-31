<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Reads the page form's tree settings before the page is saved.
 */
class PrepareHierarchy implements ObserverInterface
{
    /**
     * Sets whether the page keeps its own address. A new page that is nowhere in a tree does.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $page = $observer->getEvent()->getData('object');
        $root = $page->getData('hierarchy_root');
        if ($root === null) {
            return;
        }

        $nowhere = !$page->getId() && trim((string) $page->getData('hierarchy_nodes'), '{}[] "') === '';
        $page->setData('website_root', (int) ($nowhere || (bool) $root));
    }
}
