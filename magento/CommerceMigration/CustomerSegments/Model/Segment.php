<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model;

use CommerceMigration\CustomerSegments\Model\Condition\RootFactory;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Rule\Model\AbstractModel;
use Magento\Rule\Model\Action\CollectionFactory;

/**
 * A customer segment with its tree of conditions.
 */
class Segment extends AbstractModel
{
    public const APPLY_TO_BOTH = 0;
    public const APPLY_TO_REGISTERED = 1;
    public const APPLY_TO_VISITORS = 2;

    /** @var RootFactory */
    private RootFactory $rootFactory;

    /** @var CollectionFactory */
    private CollectionFactory $actionFactory;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param TimezoneInterface $localeDate
     * @param RootFactory $rootFactory
     * @param CollectionFactory $actionFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        TimezoneInterface $localeDate,
        RootFactory $rootFactory,
        CollectionFactory $actionFactory
    ) {
        $this->rootFactory = $rootFactory;
        $this->actionFactory = $actionFactory;
        parent::__construct($context, $registry, $formFactory, $localeDate);
    }

    /**
     * Resource of the model.
     *
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init(ResourceModel\Segment::class);
    }

    /**
     * The outermost condition group.
     *
     * @return \CommerceMigration\CustomerSegments\Model\Condition\Root
     */
    public function getConditionsInstance()
    {
        return $this->rootFactory->create();
    }

    /**
     * Segments have no actions.
     *
     * @return \Magento\Rule\Model\Action\Collection
     */
    public function getActionsInstance()
    {
        return $this->actionFactory->create();
    }

    /**
     * Keep who it applies to, and note the events to listen to.
     *
     * @return $this
     */
    public function beforeSave()
    {
        if (!$this->getData('processing_frequency')) {
            $this->setData('processing_frequency', 1);
        }

        // Who a segment applies to is chosen once: its conditions depend on it.
        if ($this->getId()) {
            if ($this->getOrigData('apply_to') !== null) {
                $this->setData('apply_to', $this->getOrigData('apply_to'));
            }
        }

        $events = $this->getData('is_active') ? $this->getConditions()->getEvents() : [];
        if ($events) {
            $events[] = 'visitor_init';
        }

        $this->setData('matched_events', $events);

        return parent::beforeSave();
    }
}
