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
use CommerceMigration\NegotiableQuote\Service\ExpirationService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * What the admin quote page shows.
 */
class AdminScreen implements ArgumentInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var Config */
    private Config $config;

    /** @var ExpirationService */
    private ExpirationService $expiration;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param Quotes $quotes
     * @param Status $status
     * @param Config $config
     * @param ExpirationService $expiration
     * @param CartRepositoryInterface $carts
     * @param PriceCurrencyInterface $currency
     */
    public function __construct(
        RequestInterface $request,
        Quotes $quotes,
        Status $status,
        Config $config,
        ExpirationService $expiration,
        CartRepositoryInterface $carts,
        PriceCurrencyInterface $currency
    ) {
        $this->request = $request;
        $this->quotes = $quotes;
        $this->status = $status;
        $this->config = $config;
        $this->expiration = $expiration;
        $this->carts = $carts;
        $this->currency = $currency;
    }

    /**
     * Get quote.
     *
     * @return array<string, mixed>
     */
    public function getQuote(): array
    {
        return $this->quotes->find((int) $this->request->getParam('id'));
    }

    /**
     * May the admin screen.
     *
     * @param array<string,mixed> $quote
     * @param string $action
     * @return bool
     */
    public function may(array $quote, string $action): bool
    {
        return $this->status->sellerMay($action, (string) $quote['status']);
    }

    /**
     * Label the admin screen.
     *
     * @param string $status
     * @return string
     */
    public function label(string $status): string
    {
        return $this->status->label($status, true);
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
     * The end date the form starts with.
     *
     * @param array<string,mixed> $quote
     * @return string
     */
    public function getExpires(array $quote): string
    {
        $date = (string) $quote['expiration_period'];
        if ($date > '1000-01-01') {
            if (!$this->expiration->isExpired($quote)) {
                return $date;
            }
        }

        return (string) $this->expiration->defaultDate((int) $quote['store_id']);
    }

    /**
     * Get comments.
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
     * Get accept.
     *
     * @return string
     */
    public function getAccept(): string
    {
        return implode(',', array_map(fn ($format) => '.' . $format, $this->config->fileFormats()));
    }

    /**
     * Price the admin screen.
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
