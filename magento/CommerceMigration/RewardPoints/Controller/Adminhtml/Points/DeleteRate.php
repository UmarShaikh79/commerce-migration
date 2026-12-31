<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Adminhtml\Points;

use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Deletes an exchange rate.
 */
class DeleteRate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_RewardPoints::manage';

    /** @var Points */
    private Points $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Points $resource
     */
    public function __construct(Context $context, Points $resource)
    {
        parent::__construct($context);
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        $this->resource->deleteRate(
            (int) $request->getParam('website_id'),
            (int) $request->getParam('customer_group_id'),
            (int) $request->getParam('direction')
        );
        $this->messageManager->addSuccessMessage(__('The rate was deleted.'));

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('reward/points/index');
    }
}
