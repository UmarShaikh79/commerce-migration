<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller;

use CommerceMigration\GiftRegistry\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * What the owner's actions share: the customer must be signed in and registries switched on, and a
 * refusal is shown as a message.
 */
abstract class CustomerAction
{
    /** @var RequestInterface */
    protected RequestInterface $request;

    /** @var Session */
    private Session $session;

    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     */
    public function __construct(ActionContext $context)
    {
        $this->request = $context->request;
        $this->session = $context->session;
        $this->results = $context->results;
        $this->messages = $context->messages;
        $this->config = $context->config;
    }

    /**
     * Runs the change and goes back to a page.
     *
     * @param callable $change Gets the customer id; returns the success message.
     * @param string $path
     * @param array<string,mixed> $params
     * @return Redirect
     */
    protected function change(callable $change, string $path, array $params = []): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->config->isEnabled()) {
            return $redirect->setPath('');
        }

        if (!$this->session->isLoggedIn()) {
            return $redirect->setPath('customer/account/login');
        }

        try {
            $this->messages->addSuccessMessage((string) $change((int) $this->session->getCustomerId()));
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
            $path = $this->failurePath($path);
        }

        return $redirect->setPath($path, $params);
    }

    /**
     * Where to go when the change is refused.
     *
     * @param string $path
     * @return string
     */
    protected function failurePath(string $path): string
    {
        return $path;
    }
}
