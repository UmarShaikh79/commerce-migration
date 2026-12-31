<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Observer;

use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Removes the tree of a deleted store view or website.
 */
class DeleteStoreTree implements ObserverInterface
{
    /** @var Nodes */
    private Nodes $nodes;

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     */
    public function __construct(Nodes $nodes)
    {
        $this->nodes = $nodes;
    }

    /**
     * Deletes the trees that no place shows any more.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $store = $observer->getEvent()->getData('store');
        if ($store !== null) {
            $this->nodes->deleteTree(new Scope(Config::SCOPE_STORE, (int) $store->getId()));
            return;
        }

        $website = $observer->getEvent()->getData('website');
        $this->nodes->deleteTree(new Scope(Config::SCOPE_WEBSITE, (int) $website->getId()));
        foreach ($website->getStoreIds() as $storeId) {
            $this->nodes->deleteTree(new Scope(Config::SCOPE_STORE, (int) $storeId));
        }
    }
}
