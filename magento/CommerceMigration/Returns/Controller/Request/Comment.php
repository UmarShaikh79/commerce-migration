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
use CommerceMigration\Returns\Service\HandlingService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultInterface;

/**
 * The customer writes to the store.
 */
class Comment extends Action implements HttpPostActionInterface
{
    /** @var HandlingService */
    private HandlingService $handling;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param HandlingService $handling
     */
    public function __construct(
        ActionContext $context,
        HandlingService $handling
    ) {
        parent::__construct($context);
        $this->handling = $handling;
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
            $this->handling->customerComment($rma, (string) $request->getParam('comment'));
        }, (string) __('Your message was sent.'));

        return $this->redirect('returns/request/view', ['id' => $rma->id]);
    }
}
