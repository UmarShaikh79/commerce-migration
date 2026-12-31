<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Controller\Adminhtml\Manage;

use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Mapper\ScopeMapper;
use CommerceMigration\CmsHierarchy\Model\Config;
use Magento\Backend\App\Action as BackendAction;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * What the changes to the trees share: permission, the chosen place, messages and the way back.
 */
abstract class Action extends BackendAction
{
    public const ADMIN_RESOURCE = 'Magento_VersionsCms::hierarchy';

    /** @var ScopeMapper */
    protected ScopeMapper $scopes;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param ScopeMapper $scopes
     * @param Config $config
     */
    public function __construct(Context $context, ScopeMapper $scopes, Config $config)
    {
        parent::__construct($context);
        $this->scopes = $scopes;
        $this->config = $config;
    }

    /**
     * Makes the change and goes back to the tree.
     *
     * @return ResultInterface
     */
    public function execute()
    {
        $scope = $this->scopes->map((string) $this->getRequest()->getParam('scope'));
        $result = $this->resultRedirectFactory->create();
        $result->setPath('*/*/index', ['scope' => $scope->type, 'id' => $scope->id]);
        if (!$this->config->isEnabled()) {
            return $result;
        }

        if (!$this->getRequest()->isPost()) {
            return $result;
        }

        try {
            $this->messageManager->addSuccessMessage($this->change($scope));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->messageManager->addExceptionMessage($exception, __('Something went wrong with the page tree.'));
        }

        return $result;
    }

    /**
     * The change itself.
     *
     * @param Scope $scope The place shown in the editor.
     * @return \Magento\Framework\Phrase What to tell the admin.
     */
    abstract protected function change(Scope $scope);
}
