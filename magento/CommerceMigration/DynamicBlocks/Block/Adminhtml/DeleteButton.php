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
 * Deletes the block being edited.
 */
class DeleteButton implements ButtonProviderInterface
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
        $bannerId = (int) $this->request->getParam('id');
        if ($bannerId === 0) {
            return [];
        }

        $message = json_encode((string) __('Delete this dynamic block?'), JSON_HEX_APOS | JSON_HEX_QUOT);
        $url = json_encode($this->urls->getUrl('*/*/delete', ['id' => $bannerId]), JSON_HEX_APOS | JSON_HEX_QUOT);

        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf('deleteConfirm(%s, %s, {"data": {}})', $message, $url),
            'sort_order' => 20,
        ];
    }
}
