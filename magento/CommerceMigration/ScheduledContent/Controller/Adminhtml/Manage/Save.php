<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Controller\Adminhtml\Manage;

use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Service\Clock;
use CommerceMigration\ScheduledContent\Service\UpdateEditor;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;

/**
 * Saves name and times of an update.
 */
class Save extends AbstractChange implements HttpPostActionInterface
{
    /** @var UpdateEditor */
    private UpdateEditor $editor;

    /** @var Clock */
    private Clock $clock;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param UpdateEditor $editor
     * @param Clock $clock
     */
    public function __construct(Context $context, UpdateEditor $editor, Clock $clock)
    {
        parent::__construct($context);
        $this->editor = $editor;
        $this->clock = $clock;
    }

    /**
     * @inheritDoc
     */
    protected function change(): int
    {
        $request = $this->getRequest();
        $start = $this->clock->toUtc((string) $request->getParam('start'));
        $end = $this->clock->toUtc((string) $request->getParam('end'));
        $updateId = (int) $request->getParam('update_id');
        if ($start === null) {
            if ($updateId === 0) {
                throw new ChangeException(__('Give the update a start.'));
            }
        }

        return $this->editor->save(
            $updateId,
            (string) $request->getParam('name'),
            (string) $request->getParam('description'),
            (string) $start,
            $end
        );
    }
}
