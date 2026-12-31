<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Index;

use CommerceMigration\GiftRegistry\Controller\ActionContext;
use CommerceMigration\GiftRegistry\Controller\CustomerAction;
use CommerceMigration\GiftRegistry\Service\Mailer;
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Emails the link to invitees.
 */
class Send extends CustomerAction implements HttpPostActionInterface
{
    /** @var RegistryService */
    private RegistryService $registries;

    /** @var Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param RegistryService $registries
     * @param Mailer $mailer
     */
    public function __construct(
        ActionContext $context,
        RegistryService $registries,
        Mailer $mailer
    ) {
        parent::__construct($context);
        $this->registries = $registries;
        $this->mailer = $mailer;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $registryId = (int) $this->request->getParam('id');

        return $this->change(function (int $customerId) use ($registryId) {
            $sent = $this->mailer->share(
                $this->registries->own($customerId, $registryId),
                (array) $this->request->getParam('recipients', []),
                (string) $this->request->getParam('sender_name'),
                (string) $this->request->getParam('sender_message')
            );

            return __('You shared the gift registry for %1 emails.', $sent);
        }, 'giftregistry/index/index');
    }

    /**
     * Back to the sharing form.
     *
     * @param string $path
     * @return string
     */
    protected function failurePath(string $path): string
    {
        return 'giftregistry/index/share/id/' . (int) $this->request->getParam('id');
    }
}
