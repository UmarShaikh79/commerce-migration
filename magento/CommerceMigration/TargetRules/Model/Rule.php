<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model;

use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Rule\Model\AbstractModel;

/**
 * One related product rule: which products show others, and which are shown.
 */
class Rule extends AbstractModel
{
    public const RELATED = 1;
    public const UPSELL = 2;
    public const CROSSSELL = 3;

    /** How many products a rule gives when it does not say. */
    public const DEFAULT_POSITIONS = 20;

    /** @var Condition\CombineFactory */
    private $conditions;

    /** @var Action\CombineFactory */
    private $actions;

    /**
     * Rule model with the two condition trees it builds.
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param TimezoneInterface $localeDate
     * @param Condition\CombineFactory $conditions
     * @param Action\CombineFactory $actions
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        TimezoneInterface $localeDate,
        Condition\CombineFactory $conditions,
        Action\CombineFactory $actions,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->conditions = $conditions;
        $this->actions = $actions;
        parent::__construct($context, $registry, $formFactory, $localeDate, $resource, $resourceCollection, $data);
    }

    /**
     * Set up the resource.
     *
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init(RuleResource::class);
    }

    /**
     * The tree that the shown product is tested against.
     *
     * @return \Magento\Rule\Model\Condition\Combine
     */
    public function getConditionsInstance()
    {
        return $this->conditions->create();
    }

    /**
     * The tree that picks the products to offer.
     *
     * @return \Magento\Rule\Model\Condition\Combine
     */
    public function getActionsInstance()
    {
        return $this->actions->create();
    }

    /**
     * How many products this rule may give.
     *
     * @return int
     */
    public function getPositions(): int
    {
        return (int) $this->getData('positions_limit') ?: self::DEFAULT_POSITIONS;
    }
}
