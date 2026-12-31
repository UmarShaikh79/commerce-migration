<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Escaper;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Sends a gift card code to the person it is for.
 */
class CardMailer
{
    private const BOUGHT = 'giftcard/email/';
    private const SENT = 'giftcard/giftcardaccount_email/';

    /** @var TransportBuilder */
    private TransportBuilder $transports;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $config;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var Escaper */
    private Escaper $escaper;

    /**
     * Constructor.
     *
     * @param TransportBuilder $transports
     * @param PriceCurrencyInterface $currency
     * @param LoggerInterface $logger
     * @param ScopeConfigInterface $config
     * @param StoreManagerInterface $stores
     * @param Escaper $escaper
     */
    public function __construct(
        TransportBuilder $transports,
        PriceCurrencyInterface $currency,
        LoggerInterface $logger,
        ScopeConfigInterface $config,
        StoreManagerInterface $stores,
        Escaper $escaper
    ) {
        $this->transports = $transports;
        $this->currency = $currency;
        $this->logger = $logger;
        $this->config = $config;
        $this->stores = $stores;
        $this->escaper = $escaper;
    }

    /**
     * The mail of a bought card, with every code of the order line in it.
     *
     * @param string $email
     * @param string[] $codes
     * @param array<string,mixed> $values name, sender, sender_email, message, amount, redeemable, template
     * @param int $storeId
     * @return bool
     */
    public function sendBought(string $email, array $codes, array $values, int $storeId): bool
    {
        $sender = (string) ($values['sender'] ?? '');
        $senderEmail = (string) ($values['sender_email'] ?? '');
        $list = '';
        foreach ($codes as $code) {
            $list .= '<p><strong>' . $this->escaper->escapeHtml($code) . '</strong></p>';
        }

        return $this->deliver($email, self::BOUGHT, (string) ($values['template'] ?? ''), [
            'name' => (string) ($values['name'] ?? ''),
            'email' => $email,
            'sender_name' => $sender,
            'sender_name_with_email' => $senderEmail === '' ? $sender : $sender . ' <' . $senderEmail . '>',
            'gift_message' => (string) ($values['message'] ?? ''),
            'giftcards' => $list,
            'is_multiple_codes' => count($codes) > 1,
            'is_redeemable' => (bool) ($values['redeemable'] ?? false),
        ], (float) ($values['amount'] ?? 0), $storeId);
    }

    /**
     * The mail the admin sends for one card.
     *
     * @param string $email
     * @param string $name
     * @param string $code
     * @param float $balance
     * @param int $storeId
     * @return bool
     */
    public function sendAccount(string $email, string $name, string $code, float $balance, int $storeId): bool
    {
        return $this->deliver($email, self::SENT, '', ['name' => $name, 'code' => $code], $balance, $storeId);
    }

    /**
     * Deliver the card mailer.
     *
     * @param string $email
     * @param string $section
     * @param string $template
     * @param array<string,mixed> $values
     * @param float $amount base currency
     * @param int $storeId
     * @return bool
     */
    private function deliver(
        string $email,
        string $section,
        string $template,
        array $values,
        float $amount,
        int $storeId
    ): bool {
        try {
            $store = $this->stores->getStore($storeId);
            $values['balance'] = $this->currency->convertAndFormat($amount, false, 2, $storeId);
            $values['store'] = $store;
            $values['store_name'] = $store->getName();
            $this->transports->setTemplateIdentifier($template ?: $this->setting($section . 'template', $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($values)
                ->setFromByScope($this->setting($section . 'identity', $storeId), $storeId)
                ->addTo($email, (string) $values['name'])
                ->getTransport()
                ->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Gift card mail not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * Setting the card mailer.
     *
     * @param string $path
     * @param int $storeId
     * @return string
     */
    private function setting(string $path, int $storeId): string
    {
        return (string) $this->config->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
