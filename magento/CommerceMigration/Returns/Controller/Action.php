<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller;

use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;

/**
 * Shared by the storefront return actions: returns switched on, and a signed-in customer or a proven guest.
 */
abstract class Action
{
    /** @var ActionContext */
    protected ActionContext $context;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     */
    public function __construct(ActionContext $context)
    {
        $this->context = $context;
    }

    /**
     * Runs the action.
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->context->config->isEnabled()) {
            return $this->context->results->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }

        if ($this->context->access->isGuest()) {
            $proof = $this->context->guest->loadValidOrder($this->context->request);
            if ($proof instanceof ResultInterface) {
                return $proof;
            }
        }

        return $this->run();
    }

    /**
     * The action itself.
     *
     * @return ResultInterface
     */
    abstract protected function run(): ResultInterface;

    /**
     * Sends the visitor to another page.
     *
     * @param string $path
     * @param array<string,mixed> $params
     * @return Redirect
     */
    protected function redirect(string $path, array $params = []): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->context->results->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath($path, $params);
    }

    /**
     * Does a change and reports how it went.
     *
     * @param callable $change
     * @param string $success
     * @return bool
     */
    protected function attempt(callable $change, string $success): bool
    {
        try {
            $change();
        } catch (LocalizedException $exception) {
            $this->context->messages->addErrorMessage($exception->getMessage());

            return false;
        } catch (\Exception $exception) {
            $this->context->logger->error('Return not saved.', ['exception' => $exception]);
            $this->context->messages->addErrorMessage((string) __('The return could not be saved.'));

            return false;
        }

        $this->context->messages->addSuccessMessage($success);

        return true;
    }

    /**
     * A page with a title.
     *
     * @param string $title
     * @return ResultInterface
     */
    protected function page(string $title): ResultInterface
    {
        $page = $this->context->results->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set($title);

        return $page;
    }
}
