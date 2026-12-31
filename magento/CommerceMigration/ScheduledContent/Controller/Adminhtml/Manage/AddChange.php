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
 * Adds a change to an update.
 */
class AddChange extends AbstractChange implements HttpPostActionInterface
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
        $request = $this->getRequest();
        $updateId = (int) $request->getParam('update_id');
        $this->editor->addChange(
            $updateId,
            (string) $request->getParam('type'),
            (string) $request->getParam('reference'),
            (int) $request->getParam('store_id'),
            (string) $request->getParam('field'),
            (string) $request->getParam('value')
        );

        return $updateId;
    }
}
