<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Adminhtml\System;

use CommerceMigration\GiftCard\Model\Config;
use CommerceMigration\GiftCard\Model\ResourceModel\CodePool as CodePoolResource;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * Shows how many codes are free, with a link that generates more.
 */
class CodePool extends Field
{
    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\CodePool */
    private CodePoolResource $pool;

    /** @var \CommerceMigration\GiftCard\Model\Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CodePoolResource $pool
     * @param Config $config
     * @param array $data
     */
    public function __construct(Context $context, CodePoolResource $pool, Config $config, array $data = [])
    {
        parent::__construct($context, $data);
        $this->pool = $pool;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $free = $this->pool->countFree();
        $low = $free < $this->config->getPoolThreshold() ? ' — ' . __('low') : '';

        return '<p>' . $this->escapeHtml($free . $low) . '</p><a class="action-default" href="'
            . $this->escapeUrl($this->getUrl('commerce_giftcard/account/generate')) . '">'
            . $this->escapeHtml(__('Generate Codes')) . '</a><p class="note"><span>'
            . $this->escapeHtml(__('Save changed settings first.')) . '</span></p>';
    }
}
