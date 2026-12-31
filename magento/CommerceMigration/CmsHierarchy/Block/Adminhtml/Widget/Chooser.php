<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block\Adminhtml\Widget;

use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use CommerceMigration\CmsHierarchy\Model\ScopeNames;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;

/**
 * Lists the nodes of every tree to pick the widget's target from.
 */
class Chooser extends Template
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var ScopeNames */
    private ScopeNames $names;

    /** @var Factory */
    private Factory $elements;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Nodes $nodes
     * @param ScopeNames $names
     * @param Factory $elements
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Nodes $nodes,
        ScopeNames $names,
        Factory $elements,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->nodes = $nodes;
        $this->names = $names;
        $this->elements = $elements;
    }

    /**
     * Turns the widget field into a list of nodes.
     *
     * @param AbstractElement $element
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element)
    {
        $select = $this->elements->create('select', ['data' => $element->getData()]);
        $select->setId($element->getId())->setForm($element->getForm())->addClass('select admin__control-select');
        $values = [['value' => '', 'label' => __('Select a page or node.')]];
        foreach ($this->nodes->all() as $node) {
            $values[] = [
                'value' => $node->id,
                'label' => sprintf(
                    '%s: %s%s',
                    $this->names->name($node->scope, $node->scopeId),
                    str_repeat('— ', max(0, $node->level - 1)),
                    $node->getTitle()
                ),
            ];
        }

        $select->setValues($values);
        $element->setData('value', '');
        $element->setData('after_element_html', $select->getElementHtml());

        return $element;
    }
}
