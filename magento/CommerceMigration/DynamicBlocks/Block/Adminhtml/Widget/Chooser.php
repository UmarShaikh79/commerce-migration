<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Block\Adminhtml\Widget;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\Factory;

/**
 * Picks blocks and their order for a widget.
 */
class Chooser extends Template
{
    /** @var mixed */
    protected $_template = 'CommerceMigration_DynamicBlocks::chooser.phtml';

    /** @var Banners */
    private Banners $banners;

    /** @var Factory */
    private Factory $elements;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Banners $banners
     * @param Factory $elements
     * @param array<mixed> $data
     */
    public function __construct(Context $context, Banners $banners, Factory $elements, array $data = [])
    {
        parent::__construct($context, $data);
        $this->banners = $banners;
        $this->elements = $elements;
    }

    /**
     * Turns the widget field into a hidden value and a list to pick from.
     *
     * @param AbstractElement $element
     * @return AbstractElement
     */
    public function prepareElementHtml(AbstractElement $element)
    {
        $hidden = $this->elements->create('hidden', ['data' => $element->getData()]);
        $hidden->setId($element->getId())->setForm($element->getForm());

        $this->setData('value_id', $element->getId());
        $this->setData('chosen', array_filter(explode(',', (string) $element->getValue())));
        $element->setValue('');
        $element->setData('after_element_html', $hidden->getElementHtml() . $this->toHtml());

        return $element;
    }

    /**
     * Every block, the chosen ones first and in their order.
     *
     * @return array<int, string>
     */
    public function getBlocks(): array
    {
        $names = $this->banners->names();
        $chosen = array_intersect_key(array_flip(array_map('intval', (array) $this->getData('chosen'))), $names);

        return array_replace($chosen, $names);
    }
}
