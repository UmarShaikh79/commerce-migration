<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block\Adminhtml\Rule\Edit;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Segment as SegmentResource;
use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Form\Renderer\FieldsetFactory;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Rule\Block\Actions;
use Magento\Rule\Block\Conditions;

/**
 * The fields of a rule and its two condition builders.
 */
class Form extends Generic
{
    /** @var Conditions */
    private Conditions $conditions;

    /** @var Actions */
    private Actions $actions;

    /** @var FieldsetFactory */
    private FieldsetFactory $fieldsetFactory;

    /** @var SegmentResource */
    private SegmentResource $segments;

    /** @var RuleResource */
    private RuleResource $rules;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param Conditions $conditions
     * @param Actions $actions
     * @param FieldsetFactory $fieldsetFactory
     * @param SegmentResource $segments
     * @param RuleResource $rules
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Conditions $conditions,
        Actions $actions,
        FieldsetFactory $fieldsetFactory,
        SegmentResource $segments,
        RuleResource $rules,
        array $data = []
    ) {
        $this->conditions = $conditions;
        $this->actions = $actions;
        $this->fieldsetFactory = $fieldsetFactory;
        $this->segments = $segments;
        $this->rules = $rules;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Build the form.
     *
     * @return $this
     */
    protected function _prepareForm()
    {
        $rule = $this->_coreRegistry->registry('commerce_rule');
        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]]);
        $this->addGeneral($form, (int) $rule->getId());
        $this->addTree($form, $rule, 'conditions', __('Products that show the rule (empty means every product)'));
        $this->addTree($form, $rule, 'actions', __('Products to display (empty means any product)'));

        $values = $rule->getData() + ['is_active' => 1, 'apply_to' => 1];
        $values['customer_segment_ids'] = $rule->getId() ? $this->rules->segmentIds((int) $rule->getId()) : [];
        $form->setValues($values);
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }

    /**
     * The plain fields.
     *
     * @param \Magento\Framework\Data\Form $form
     * @param int $ruleId
     * @return void
     */
    private function addGeneral($form, int $ruleId): void
    {
        $general = $form->addFieldset('general', ['legend' => __('Rule')]);
        if ($ruleId) {
            $general->addField('rule_id', 'hidden', ['name' => 'rule_id']);
        }

        $general->addField('name', 'text', ['name' => 'name', 'label' => __('Rule Name'), 'required' => true]);
        $general->addField('sort_order', 'text', [
            'name' => 'sort_order',
            'label' => __('Priority'),
            'note' => __('A lower number goes first.'),
        ]);
        $general->addField(
            'is_active',
            'select',
            ['name' => 'is_active', 'label' => __('Status'), 'options' => ['1' => __('Active'), '0' => __('Inactive')]]
        );
        $general->addField('apply_to', 'select', [
            'name' => 'apply_to',
            'label' => __('Apply To'),
            'options' => ['1' => __('Related Products'), '2' => __('Up-sells'), '3' => __('Cross-sells')],
        ]);
        foreach (['from_date' => __('From Date'), 'to_date' => __('To Date')] as $code => $label) {
            $general->addField($code, 'date', [
                'name' => $code,
                'label' => $label,
                'date_format' => $this->_localeDate->getDateFormat(\IntlDateFormatter::SHORT),
            ]);
        }

        $general->addField('positions_limit', 'text', [
            'name' => 'positions_limit',
            'label' => __('Result Limit'),
            'note' => __('How many products this rule may give; 0 means 20.'),
        ]);
        $general->addField('customer_segment_ids', 'multiselect', [
            'name' => 'customer_segment_ids[]',
            'label' => __('Customer Segments'),
            'note' => __('None chosen means everyone.'),
            'values' => $this->segmentOptions(),
        ]);
    }

    /**
     * One condition builder.
     *
     * @param \Magento\Framework\Data\Form $form
     * @param \CommerceMigration\TargetRules\Model\Rule $rule
     * @param string $tree
     * @param \Magento\Framework\Phrase $legend
     * @return void
     */
    private function addTree($form, $rule, string $tree, $legend): void
    {
        $id = $tree . '_fieldset';
        $url = $this->getUrl('*/*/newConditionHtml', ['form' => $id, 'tree' => $tree]);
        $renderer = $this->fieldsetFactory->create()
            ->setTemplate('Magento_CatalogRule::promo/fieldset.phtml')
            ->setNewChildUrl($url);
        $builder = $form->addFieldset($id, ['legend' => $legend])->setRenderer($renderer);
        $root = $tree === 'actions' ? $rule->getActions() : $rule->getConditions();
        $root->setJsFormObject($id);
        $builder->addField($tree, 'text', ['name' => $tree, 'label' => $legend])
            ->setRule($rule)
            ->setRenderer($tree === 'actions' ? $this->actions : $this->conditions);
    }

    /**
     * The segments to choose from.
     *
     * @return array
     */
    private function segmentOptions(): array
    {
        $options = [];
        foreach ($this->segments->all() as $segment) {
            $options[] = ['value' => (int) $segment['segment_id'], 'label' => $segment['name']];
        }

        return $options;
    }
}
