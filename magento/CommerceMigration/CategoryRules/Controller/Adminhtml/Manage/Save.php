<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Controller\Adminhtml\Manage;

use CommerceMigration\CategoryRules\Service\RuleService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Saves a rule.
 */
class Save extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\CategoryRules\Service\RuleService */
    private RuleService $service;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RuleService $service
     */
    public function __construct(
        Context $context,
        RuleService $service
    ) {
        parent::__construct($context);
        $this->service = $service;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_CategoryRules::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $request = $this->getRequest();
            $this->service->save((int) $request->getParam('category_id'), (string) $request->getParam('conditions'));
            $this->messageManager->addSuccessMessage((string) __('Saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('categoryrules/manage/index');
    }
}
