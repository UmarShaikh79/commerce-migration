<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\ViewModel;

use CommerceMigration\Invitations\Model\ResourceModel\Invitations;
use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the admin screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\Invitations\Model\ResourceModel\Invitations */
    private Invitations $invitations;

    private CollectionFactory $groups;

    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Invitations $invitations
     */
    public function __construct(
        Invitations $invitations,
        CollectionFactory $groups,
        StoreManagerInterface $storeManager
    ) {
        $this->invitations = $invitations;
        $this->groups = $groups;
        $this->storeManager = $storeManager;
    }

    /**
     * Get invitations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getInvitations(): array
    {
        return $this->invitations->all();
    }

    /**
     * @return array Store view names by number.
     */
    public function getStores(): array
    {
        $stores = [];
        foreach ($this->storeManager->getStores() as $store) {
            $stores[(int) $store->getId()] = (string) $store->getName();
        }

        return $stores;
    }

    /**
     * @return array Customer group names by number, without guests.
     */
    public function getGroups(): array
    {
        $groups = [];
        foreach ($this->groups->create() as $group) {
            if ((int) $group->getId() === 0) {
                continue;
            }

            $groups[(int) $group->getId()] = (string) $group->getCustomerGroupCode();
        }

        return $groups;
    }
}
