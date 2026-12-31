<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * One change to a catalog, with its messages and the way back.
 */
abstract class AbstractChange extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_SharedCatalog::manage';

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $catalogId = (int) $this->getRequest()->getParam('entity_id');
        try {
            $catalogId = $this->change($catalogId);
            $this->messageManager->addSuccessMessage((string) __('The shared catalog was saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Shared catalog not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $catalogId
            ? $redirect->setPath('sharedcatalogs/manage/edit', ['entity_id' => $catalogId])
            : $redirect->setPath('sharedcatalogs/manage/index');
    }

    /**
     * Change the abstract change.
     *
     * @param int $catalogId 0 for a new catalog.
     * @return int The catalog to show next, 0 for the list.
     */
    abstract protected function change(int $catalogId): int;

    /**
     * The non-empty lines of a text field.
     *
     * @param string $name
     * @return string[]
     */
    protected function lines(string $name): array
    {
        $lines = preg_split('/\R/', (string) $this->getRequest()->getParam($name)) ?: [];

        return array_values(array_filter(array_map('trim', $lines), 'strlen'));
    }

    /**
     * The ids ticked in a list.
     *
     * @param string $name
     * @return int[]
     */
    protected function ids(string $name): array
    {
        return array_map('intval', (array) $this->getRequest()->getParam($name, []));
    }
}
