<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Controller\Adminhtml\Manage;

use CommerceMigration\TargetRules\Service\RuleSaver;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Stores the rule form.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_TargetRules::manage';

    /** @var RuleSaver */
    private RuleSaver $saver;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RuleSaver $saver
     */
    public function __construct(Context $context, RuleSaver $saver)
    {
        parent::__construct($context);
        $this->saver = $saver;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $data = (array) $this->getRequest()->getPostValue();
        $id = (int) ($data['rule_id'] ?? 0);
        try {
            $id = $this->saver->save($id, $data);
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $id ? $redirect->setPath('*/*/edit', ['id' => $id]) : $redirect->setPath('*/*/new');
        }

        $this->messageManager->addSuccessMessage(__('You saved the rule.'));

        return $redirect->setPath('*/*/edit', ['id' => $id]);
    }
}
