<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Block\Adminhtml\Segment\Edit;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Form\Generic;
use Magento\Backend\Block\Widget\Form\Renderer\FieldsetFactory;
use Magento\Framework\Data\FormFactory;
use Magento\Framework\Registry;
use Magento\Rule\Block\Conditions;
use Magento\Store\Model\System\Store;

/**
 * The fields of a segment and its condition builder.
 */
class Form extends Generic
{
    /** @var Conditions */
    private Conditions $conditions;

    /** @var FieldsetFactory */
    private FieldsetFactory $fieldsetFactory;

    /** @var Store */
    private Store $stores;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param FormFactory $formFactory
     * @param Conditions $conditions
     * @param FieldsetFactory $fieldsetFactory
     * @param Store $stores
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        FormFactory $formFactory,
        Conditions $conditions,
        FieldsetFactory $fieldsetFactory,
        Store $stores,
        array $data = []
    ) {
        $this->conditions = $conditions;
        $this->fieldsetFactory = $fieldsetFactory;
        $this->stores = $stores;
        parent::__construct($context, $registry, $formFactory, $data);
    }

    /**
     * Build the form.
     *
     * @return $this
     */
    protected function _prepareForm()
    {
        $segment = $this->_coreRegistry->registry('commerce_segment');
        $form = $this->_formFactory->create(['data' => [
            'id' => 'edit_form',
            'action' => $this->getUrl('*/*/save'),
            'method' => 'post',
        ]]);
        $general = $form->addFieldset('general', ['legend' => __('Segment')]);
        if ($segment->getId()) {
            $general->addField('segment_id', 'hidden', ['name' => 'segment_id']);
        }

        $yesNo = ['1' => __('Active'), '0' => __('Inactive')];
        $general->addField('name', 'text', ['name' => 'name', 'label' => __('Segment Name'), 'required' => true]);
        $general->addField('description', 'textarea', ['name' => 'description', 'label' => __('Description')]);
        $general->addField('website_ids', 'multiselect', [
            'name' => 'website_ids[]',
            'label' => __('Assigned to Website'),
            'required' => true,
            'values' => $this->stores->getWebsiteValuesForForm(),
        ]);
        $general->addField(
            'is_active',
            'select',
            ['name' => 'is_active', 'label' => __('Status'), 'options' => $yesNo]
        );
        $general->addField('apply_to', 'select', [
            'name' => 'apply_to',
            'label' => __('Apply To'),
            'disabled' => (bool) $segment->getId(),
            'note' => __('Chosen once, when the segment is created.'),
            'options' => [
                '0' => __('Visitors and Registered Customers'),
                '1' => __('Registered Customers'),
                '2' => __('Visitors'),
            ],
        ]);

        $renderer = $this->fieldsetFactory->create()
            ->setTemplate('Magento_CatalogRule::promo/fieldset.phtml')
            ->setNewChildUrl($this->getUrl('*/*/newConditionHtml', ['form' => 'conditions_fieldset']));
        $builder = $form->addFieldset('conditions_fieldset', [
            'legend' => __('Conditions (leave empty to take everyone the segment applies to)'),
        ])->setRenderer($renderer);
        $segment->getConditions()->setJsFormObject('conditions_fieldset');
        $builder->addField('conditions', 'text', ['name' => 'conditions', 'label' => __('Conditions')])
            ->setRule($segment)
            ->setRenderer($this->conditions);

        $form->setValues($segment->getData() + ['is_active' => 1, 'apply_to' => 0]);
        $form->setUseContainer(true);
        $this->setForm($form);

        return parent::_prepareForm();
    }
}
