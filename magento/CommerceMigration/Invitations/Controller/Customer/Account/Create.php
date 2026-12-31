<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Controller\Customer\Account;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Url\DecoderInterface;

/**
 * Keeps the link in invitations Commerce already sent working.
 */
class Create implements HttpGetActionInterface
{
    /** @var \Magento\Framework\Controller\Result\RedirectFactory */
    private RedirectFactory $redirects;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Url\DecoderInterface */
    private DecoderInterface $decoder;

    /**
     * Constructor.
     *
     * @param RedirectFactory $redirects
     * @param RequestInterface $request
     * @param DecoderInterface $decoder
     */
    public function __construct(RedirectFactory $redirects, RequestInterface $request, DecoderInterface $decoder)
    {
        $this->redirects = $redirects;
        $this->request = $request;
        $this->decoder = $decoder;
    }

    /**
     * @inheritdoc
     */
    public function execute(): Redirect
    {
        $invitation = (string) $this->decoder->decode((string) $this->request->getParam('invitation'));
        [$id, $code] = array_pad(explode(':', $invitation, 2), 2, '');

        // a broken link is turned away by the accept step, with its message
        return $this->redirects->create()->setPath('invitation/invite/accept', ['id' => (int) $id, 'code' => $code]);
    }
}
