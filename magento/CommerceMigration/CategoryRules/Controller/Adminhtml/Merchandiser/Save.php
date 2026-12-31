<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Controller\Adminhtml\Merchandiser;

use CommerceMigration\CategoryRules\Service\MerchandiserService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Adds, removes, moves or sorts the products of a category.
 */
class Save extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_CategoryRules::manage';

    private MerchandiserService $service;

    public function __construct(Context $context, MerchandiserService $service)
    {
        parent::__construct($context);
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        $category = (int) $request->getParam('category');
        $chosen = (array) $request->getParam('products', []);
        try {
            switch ((string) $request->getParam('do')) {
                case 'add':
                    $added = $this->service->add($category, $chosen, (string) $request->getParam('skus'));
                    $this->messageManager->addSuccessMessage((string) __('%1 products added.', $added));
                    break;
                case 'remove':
                    $this->service->remove($category, $chosen);
                    $this->messageManager->addSuccessMessage((string) __('Removed.'));
                    break;
                case 'sort':
                    $this->service->sort($category, (string) $request->getParam('order'));
                    $this->messageManager->addSuccessMessage((string) __('Sorted.'));
                    break;
                default:
                    $this->service->move($category, (array) $request->getParam('position', []));
                    $this->messageManager->addSuccessMessage((string) __('Positions saved.'));
            }
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)
            ->setPath('categoryrules/merchandiser/index', ['category' => $category]);
    }
}
