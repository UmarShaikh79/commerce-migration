<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Controller\Adminhtml\Manage;

use CommerceMigration\AdminLog\Model\Groups;
use CommerceMigration\AdminLog\Service\Recorder;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Saves which parts of the admin are logged.
 */
class Choose extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_AdminLog::manage';

    private Groups $groups;

    private WriterInterface $writer;

    private ReinitableConfigInterface $config;

    public function __construct(
        Context $context,
        Groups $groups,
        WriterInterface $writer,
        ReinitableConfigInterface $config
    ) {
        parent::__construct($context);
        $this->groups = $groups;
        $this->writer = $writer;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ticked = (array) $this->getRequest()->getParam('logged', []);
        $selection = [];
        foreach (array_keys($this->groups->labels()) as $code) {
            $selection[$code] = (int) in_array($code, $ticked, true);
        }

        $this->writer->save(Recorder::SELECTION, (string) json_encode($selection));
        $this->config->reinit();
        $this->messageManager->addSuccessMessage((string) __('Saved.'));

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('adminlog/manage/index');
    }
}
