<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\View;

use CommerceMigration\GiftRegistry\Model\Config;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use CommerceMigration\GiftRegistry\Service\GiftCart;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * A visitor puts wished products in the cart.
 */
class AddToCart implements HttpPostActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /** @var Session */
    private Session $checkout;

    /** @var Registries */
    private Registries $registries;

    /** @var GiftCart */
    private GiftCart $cart;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param ResultFactory $results
     * @param ManagerInterface $messages
     * @param Session $checkout
     * @param Registries $registries
     * @param GiftCart $cart
     * @param Config $config
     */
    public function __construct(
        RequestInterface $request,
        ResultFactory $results,
        ManagerInterface $messages,
        Session $checkout,
        Registries $registries,
        GiftCart $cart,
        Config $config
    ) {
        $this->request = $request;
        $this->results = $results;
        $this->messages = $messages;
        $this->checkout = $checkout;
        $this->registries = $registries;
        $this->cart = $cart;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        /** @var Redirect $redirect */
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);
        $key = (string) $this->request->getParam('id');
        $back = ['_query' => ['id' => $key]];
        $registry = $this->config->isEnabled() ? $this->registries->findByKey($key) : null;
        if ($registry === null) {
            $this->messages->addErrorMessage((string) __('The registry was not found.'));

            return $redirect->setPath('giftregistry/view/index', $back);
        }

        if (!$registry->active) {
            $this->messages->addErrorMessage((string) __('The registry was not found.'));

            return $redirect->setPath('giftregistry/view/index', $back);
        }

        try {
            $quantities = (array) $this->request->getParam('qty', []);
            foreach ($this->cart->add($this->checkout->getQuote(), $registry, $quantities) as $notice) {
                $this->messages->addNoticeMessage($notice);
            }
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());

            return $redirect->setPath('giftregistry/view/index', $back);
        }

        return $redirect->setPath('checkout/cart');
    }
}
