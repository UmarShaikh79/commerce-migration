<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\ViewModel;

use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\AccessService;
use CommerceMigration\NegotiableQuote\Service\ExpirationService;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the quote pages of the store show.
 */
class Screen implements ArgumentInterface
{
    /** @var Session */
    private Session $session;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var AccessService */
    private AccessService $access;

    /** @var Status */
    private Status $status;

    /** @var Config */
    private Config $config;

    /** @var ExpirationService */
    private ExpirationService $expiration;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param RequestInterface $request
     * @param Quotes $quotes
     * @param AccessService $access
     * @param Status $status
     * @param Config $config
     * @param ExpirationService $expiration
     * @param CartRepositoryInterface $carts
     * @param CustomerRepositoryInterface $customers
     * @param PriceCurrencyInterface $currency
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        Quotes $quotes,
        AccessService $access,
        Status $status,
        Config $config,
        ExpirationService $expiration,
        CartRepositoryInterface $carts,
        CustomerRepositoryInterface $customers,
        PriceCurrencyInterface $currency,
        StoreManagerInterface $storeManager
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->quotes = $quotes;
        $this->access = $access;
        $this->status = $status;
        $this->config = $config;
        $this->expiration = $expiration;
        $this->carts = $carts;
        $this->customers = $customers;
        $this->currency = $currency;
        $this->storeManager = $storeManager;
    }

    /**
     * May request.
     *
     * @return bool
     */
    public function mayRequest(): bool
    {
        $storeId = (int) $this->storeManager->getStore()->getId();

        return $this->access->mayRequest((int) $this->session->getCustomerId(), $storeId);
    }

    /**
     * The quotes this customer may see.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getQuotes(): array
    {
        $customerId = (int) $this->session->getCustomerId();

        return $customerId ? $this->quotes->listed($this->access->visibleCustomerIds($customerId)) : [];
    }

    /**
     * The quote of the page.
     *
     * @return array<string, mixed>
     */
    public function getQuote(): array
    {
        $id = (int) $this->request->getParam('id');

        return $this->access->visibleQuote($id, (int) $this->session->getCustomerId());
    }

    /**
     * Whether the customer may do this to the quote now.
     *
     * @param array<string,mixed> $quote
     * @param string $action
     * @return bool
     */
    public function may(array $quote, string $action): bool
    {
        $resource = $action === Status::CHECKOUT ? AccessService::CHECKOUT : AccessService::MANAGE;

        return $this->status->buyerMay($action, (string) $quote['status'])
            && $this->access->mayAct($quote, (int) $this->session->getCustomerId(), $resource);
    }

    /**
     * Label the screen.
     *
     * @param string $status
     * @return string
     */
    public function label(string $status): string
    {
        return $this->status->label($status, false);
    }

    /**
     * Get items.
     *
     * @param int $quoteId
     * @return \Magento\Quote\Model\Quote\Item[]
     */
    public function getItems(int $quoteId): array
    {
        return $this->carts->get($quoteId)->getAllVisibleItems();
    }

    /**
     * Get list prices.
     *
     * @param int $quoteId
     * @return array<int, float>
     */
    public function getListPrices(int $quoteId): array
    {
        return $this->quotes->originalPrices($quoteId);
    }

    /**
     * Messages with their files.
     *
     * @param int $quoteId
     * @return array<int, array<string, mixed>>
     */
    public function getComments(int $quoteId): array
    {
        $files = [];
        foreach ($this->quotes->attachments($quoteId) as $file) {
            $files[(int) $file['comment_id']][] = $file;
        }

        $comments = $this->quotes->comments($quoteId);
        foreach ($comments as &$comment) {
            $comment['files'] = $files[(int) $comment['entity_id']] ?? [];
        }

        return $comments;
    }

    /**
     * Get history.
     *
     * @param int $quoteId
     * @return array<int, array<string, mixed>>
     */
    public function getHistory(int $quoteId): array
    {
        return $this->quotes->history($quoteId);
    }

    /**
     * The buyer's address book, for the shipping address.
     *
     * @return array<int, string>
     */
    public function getAddresses(): array
    {
        $options = [];
        $customer = $this->customers->getById((int) $this->session->getCustomerId());
        foreach ((array) $customer->getAddresses() as $address) {
            $parts = [
                trim($address->getFirstname() . ' ' . $address->getLastname()),
                implode(' ', (array) $address->getStreet()),
                $address->getCity(),
                $address->getPostcode(),
                $address->getCountryId(),
            ];
            $options[(int) $address->getId()] = implode(', ', array_filter($parts));
        }

        return $options;
    }

    /**
     * The address the quote ships to now, as one line.
     *
     * @param int $quoteId
     * @return string
     */
    public function getShippingAddress(int $quoteId): string
    {
        $address = $this->carts->get($quoteId)->getShippingAddress();
        $parts = [
            trim($address->getFirstname() . ' ' . $address->getLastname()),
            implode(' ', (array) $address->getStreet()),
            $address->getCity(),
            $address->getPostcode(),
            $address->getCountryId(),
        ];

        return implode(', ', array_filter($parts));
    }

    /**
     * Tells whether it is expired.
     *
     * @param array<string,mixed> $quote
     * @return bool
     */
    public function isExpired(array $quote): bool
    {
        return $this->expiration->isExpired($quote);
    }

    /**
     * File kinds the upload field accepts.
     *
     * @return string
     */
    public function getAccept(): string
    {
        return implode(',', array_map(fn ($format) => '.' . $format, $this->config->fileFormats()));
    }

    /**
     * Price the screen.
     *
     * @param mixed $amount
     * @param string|null $currencyCode
     * @return string
     */
    public function price($amount, ?string $currencyCode = null): string
    {
        $precision = PriceCurrencyInterface::DEFAULT_PRECISION;

        return $this->currency->format((float) $amount, false, $precision, null, $currencyCode);
    }
}
