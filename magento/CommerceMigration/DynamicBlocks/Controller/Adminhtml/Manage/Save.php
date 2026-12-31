<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Controller\Adminhtml\Manage;

use CommerceMigration\DynamicBlocks\Service\BannerSaver;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Stores the form.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_DynamicBlocks::manage';

    /** @var BannerSaver */
    private BannerSaver $saver;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param BannerSaver $saver
     */
    public function __construct(
        Context $context,
        BannerSaver $saver
    ) {
        parent::__construct($context);
        $this->saver = $saver;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $data = (array) $this->getRequest()->getPostValue();
        $bannerId = (int) ($data['banner_id'] ?? 0);
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        try {
            $bannerId = $this->saver->save($data);
            $this->messageManager->addSuccessMessage((string) __('You saved the dynamic block.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $redirect->setRefererUrl();
        }

        if (!$this->getRequest()->getParam('back')) {
            return $redirect->setPath('*/*/index');
        }

        return $redirect->setPath('*/*/edit', ['id' => $bannerId, 'store' => (int) ($data['store_id'] ?? 0)]);
    }
}
