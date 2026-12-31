<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Controller\Adminhtml\Manage;

use CommerceMigration\ScheduledContent\Service\UpdateEditor;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;

/**
 * Removes a change from an update.
 */
class RemoveChange extends AbstractChange implements HttpPostActionInterface
{
    /** @var UpdateEditor */
    private UpdateEditor $editor;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param UpdateEditor $editor
     */
    public function __construct(Context $context, UpdateEditor $editor)
    {
        parent::__construct($context);
        $this->editor = $editor;
    }

    /**
     * @inheritDoc
     */
    protected function change(): int
    {
        $updateId = (int) $this->getRequest()->getParam('update_id');
        $this->editor->removeChange($updateId, (int) $this->getRequest()->getParam('change_id'));

        return $updateId;
    }
}
