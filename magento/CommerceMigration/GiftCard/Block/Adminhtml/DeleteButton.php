<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Adminhtml;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Delete button of a stored gift card account.
 */
class DeleteButton implements ButtonProviderInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var UrlInterface */
    private UrlInterface $url;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param UrlInterface $url
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        RequestInterface $request,
        UrlInterface $url,
        AuthorizationInterface $authorization
    ) {
        $this->request = $request;
        $this->url = $url;
        $this->authorization = $authorization;
    }

    /**
     * @inheritdoc
     */
    public function getButtonData()
    {
        $accountId = (int) $this->request->getParam('id');
        if (!$accountId) {
            return [];
        }

        if (!$this->authorization->isAllowed('CommerceMigration_GiftCard::save')) {
            return [];
        }

        $target = json_encode($this->url->getUrl('*/*/delete'));
        $question = json_encode((string) __('Delete this gift card account?'));

        return [
            'label' => __('Delete'),
            'class' => 'delete',
            'on_click' => sprintf('deleteConfirm(%s, %s, {data: {id: %d}})', $question, $target, $accountId),
            'sort_order' => 20,
        ];
    }
}
