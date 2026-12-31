<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Block\Adminhtml\Customer;

use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Framework\DataObject;

/**
 * The list an item is on, in the customer's wish list tab.
 */
class ListName extends AbstractRenderer
{
    private Lists $lists;

    /** @var array<int, string> Item id => list name. */
    private array $names = [];

    public function __construct(Context $context, Lists $lists, array $data = [])
    {
        parent::__construct($context, $data);
        $this->lists = $lists;
    }

    /**
     * @inheritdoc
     */
    public function render(DataObject $row)
    {
        $wishlistId = (int) $row->getData('wishlist_id');
        if (!isset($this->names[$wishlistId])) {
            $list = $this->lists->ofItem((int) $row->getData('wishlist_item_id'));
            $all = $this->lists->ofCustomer((int) ($list['customer_id'] ?? 0));
            foreach ($all as $id => $one) {
                $this->names[$id] = (string) $one['name'] ?: (string) __('Wish List');
            }
        }

        return $this->escapeHtml($this->names[$wishlistId] ?? '');
    }
}
