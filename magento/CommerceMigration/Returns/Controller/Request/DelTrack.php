<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Request;

use CommerceMigration\Returns\Controller\Action;
use CommerceMigration\Returns\Controller\ActionContext;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The customer takes a tracking number back.
 */
class DelTrack extends Action implements HttpPostActionInterface
{
    /** @var Returns */
    private Returns $returns;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param Returns $returns
     */
    public function __construct(
        ActionContext $context,
        Returns $returns
    ) {
        parent::__construct($context);
        $this->returns = $returns;
    }

    /**
     * @inheritDoc
     */
    protected function run(): ResultInterface
    {
        $rma = $this->context->access->rma((int) $this->context->request->getParam('id'));
        if ($rma === null) {
            return $this->redirect('returns/request/index');
        }

        $request = $this->context->request;
        $this->attempt(function () use ($rma, $request) {
            $this->returns->deleteTrack($rma->id, (int) $request->getParam('track_id'), false);
        }, (string) __('The tracking number was removed.'));

        return $this->redirect('returns/request/view', ['id' => $rma->id]);
    }
}
