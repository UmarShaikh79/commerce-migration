<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Controller\Adminhtml\Manage;

use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Role;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Saves one role's websites.
 */
class Save extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\AdminRoleLimits\Model\ResourceModel\Role */
    private Role $roles;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Role $roles
     */
    public function __construct(
        Context $context,
        Role $roles
    ) {
        parent::__construct($context);
        $this->roles = $roles;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_AdminRoleLimits::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $websiteIds = array_values(
            array_filter(array_map('intval', (array) $this->getRequest()->getParam('websites')))
        );
        $this->roles->save((int) $this->getRequest()->getParam('role_id'), $websiteIds);
        $this->messageManager->addSuccessMessage((string) __('The role was saved.'));
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('rolelimits/manage/index');
    }
}
