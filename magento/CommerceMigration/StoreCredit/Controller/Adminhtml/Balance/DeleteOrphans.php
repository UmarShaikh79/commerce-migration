<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Controller\Adminhtml\Balance;

use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Removes a customer's balances of websites that no longer exist. The address carries the admin key.
 */
class DeleteOrphans extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_StoreCredit::manage';

    /** @var Balance */
    private Balance $balances;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Balance $balances
     */
    public function __construct(Context $context, Balance $balances)
    {
        parent::__construct($context);
        $this->balances = $balances;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $customerId = (int) $this->getRequest()->getParam('id');
        $this->balances->deleteOrphans($customerId);
        $this->messageManager->addSuccessMessage(__('The orphan balances were deleted.'));

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
            ->setPath('customer/index/edit', ['id' => $customerId]);
    }
}
