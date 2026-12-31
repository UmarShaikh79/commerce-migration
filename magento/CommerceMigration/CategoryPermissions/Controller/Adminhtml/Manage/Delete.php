<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Controller\Adminhtml\Manage;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Removes one permission.
 */
class Delete extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions */
    private Permissions $permissions;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var \CommerceMigration\CategoryPermissions\Model\CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Permissions $permissions
     * @param LoggerInterface $logger
     * @param CacheCleaner $cache
     */
    public function __construct(
        Context $context,
        Permissions $permissions,
        LoggerInterface $logger,
        CacheCleaner $cache
    ) {
        parent::__construct($context);
        $this->permissions = $permissions;
        $this->logger = $logger;
        $this->cache = $cache;
    }

    public const ADMIN_RESOURCE = 'Magento_CatalogPermissions::catalog_magento_catalogpermissions';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->permissions->delete((int) $this->getRequest()->getParam('permission_id'));
            $this->cache->clean();
            $this->messageManager->addSuccessMessage((string) __('The permission was removed.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('categorypermissions/manage/index');
    }
}
