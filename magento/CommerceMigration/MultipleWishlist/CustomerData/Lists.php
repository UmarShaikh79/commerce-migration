<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\CustomerData;

use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists as ListsResource;
use Magento\Customer\CustomerData\SectionSourceInterface;
use Magento\Customer\Model\Session;

/**
 * The list names for the "which list?" picker, kept out of the page cache.
 */
class Lists implements SectionSourceInterface
{
    private Config $config;

    private ListsResource $lists;

    private Session $customerSession;

    public function __construct(Config $config, ListsResource $lists, Session $customerSession)
    {
        $this->config = $config;
        $this->lists = $lists;
        $this->customerSession = $customerSession;
    }

    /**
     * @inheritdoc
     */
    public function getSectionData(): array
    {
        $customerId = (int) $this->customerSession->getCustomerId();
        if ($customerId === 0) {
            return ['lists' => []];
        }

        if (!$this->config->isEnabled()) {
            return ['lists' => []];
        }

        $lists = [];
        foreach ($this->lists->ofCustomer($customerId) as $id => $list) {
            $lists[] = ['id' => $id, 'name' => (string) $list['name'] ?: (string) __('Wish List')];
        }

        return ['lists' => $lists, 'may_create' => count($lists) < $this->config->limit()];
    }
}
