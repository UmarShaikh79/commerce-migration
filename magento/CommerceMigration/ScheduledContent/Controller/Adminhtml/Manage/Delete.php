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
 * Removes an update.
 */
class Delete extends AbstractChange implements HttpPostActionInterface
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
        $this->editor->delete((int) $this->getRequest()->getParam('update_id'));

        return 0;
    }
}
