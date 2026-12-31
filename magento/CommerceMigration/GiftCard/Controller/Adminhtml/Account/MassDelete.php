<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Adminhtml\Account;

use CommerceMigration\GiftCard\Model\ResourceModel\Account\Grid\CollectionFactory;
use CommerceMigration\GiftCard\Service\DeleteCardService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Deletes the accounts selected in the grid.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_GiftCard::save';

    /** @var DeleteCardService */
    private DeleteCardService $deleter;

    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /** @var Filter */
    private Filter $filter;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param DeleteCardService $deleter
     * @param CollectionFactory $collections
     * @param Filter $filter
     */
    public function __construct(
        Context $context,
        DeleteCardService $deleter,
        CollectionFactory $collections,
        Filter $filter
    ) {
        parent::__construct($context);
        $this->deleter = $deleter;
        $this->collections = $collections;
        $this->filter = $filter;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = $this->filter->getCollection($this->collections->create())->getAllIds();
        $this->messageManager->addSuccessMessage(
            __('%1 gift card account(s) deleted.', $this->deleter->delete($ids))
        );

        return $this->resultRedirectFactory->create()->setPath('*/*/');
    }
}
