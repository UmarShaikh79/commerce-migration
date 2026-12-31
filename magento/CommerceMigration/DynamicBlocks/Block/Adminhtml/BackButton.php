<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Block\Adminhtml;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Returns to the list.
 */
class BackButton implements ButtonProviderInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var UrlInterface */
    private UrlInterface $urls;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param UrlInterface $urls
     */
    public function __construct(RequestInterface $request, UrlInterface $urls)
    {
        $this->request = $request;
        $this->urls = $urls;
    }

    /**
     * @inheritdoc
     */
    public function getButtonData()
    {
        return [
            'label' => __('Back'),
            'class' => 'back',
            'on_click' => sprintf("location.href = '%s';", $this->urls->getUrl('*/*/')),
            'sort_order' => 10,
        ];
    }
}
