<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Observer;

use CommerceMigration\CustomerSegments\Service\VisitorSegments;
use Magento\Framework\App\Http\Context;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps cached pages apart by segment.
 */
class SetContext implements ObserverInterface
{
    /** @var VisitorSegments */
    private VisitorSegments $visitor;

    /** @var Context */
    private Context $context;

    /**
     * Constructor.
     *
     * @param VisitorSegments $visitor
     * @param Context $context
     */
    public function __construct(VisitorSegments $visitor, Context $context)
    {
        $this->visitor = $visitor;
        $this->context = $context;
    }

    /**
     * Before a page is built.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $ids = $this->visitor->get();
        sort($ids);
        $this->context->setValue(VisitorSegments::CONTEXT, implode(',', $ids), '');
    }
}
