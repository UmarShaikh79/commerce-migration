<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\ResourceModel\Account;

use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Gift card accounts.
 */
class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'giftcardaccount_id';

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Account::class, AccountResource::class);
    }
}
