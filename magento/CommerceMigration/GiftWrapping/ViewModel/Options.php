<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\ViewModel;

use CommerceMigration\GiftWrapping\Data\ItemChoice;
use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Model\Config;
use CommerceMigration\GiftWrapping\Service\ChoiceSaver;
use CommerceMigration\GiftWrapping\Service\Media;
use Magento\Checkout\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Quote\Model\Quote;

/**
 * The gift options of the cart page.
 */
class Options implements ArgumentInterface
{
    /** @var Session */
    private Session $session;

    /** @var ChoiceSaver */
    private ChoiceSaver $saver;

    /** @var Config */
    private Config $config;

    /** @var Media */
    private Media $media;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ChoiceSaver $saver
     * @param Config $config
     * @param Media $media
     * @param PriceCurrencyInterface $currency
     */
    public function __construct(
        Session $session,
        ChoiceSaver $saver,
        Config $config,
        Media $media,
        PriceCurrencyInterface $currency
    ) {
        $this->session = $session;
        $this->saver = $saver;
        $this->config = $config;
        $this->media = $media;
        $this->currency = $currency;
    }

    /**
     * The cart.
     *
     * @return Quote
     */
    public function getQuote(): Quote
    {
        return $this->session->getQuote();
    }

    /**
     * Wrappings on offer.
     *
     * @return array<int, Wrapping>
     */
    public function getWrappings(): array
    {
        return $this->saver->offered($this->getQuote());
    }

    /**
     * Lines that may be wrapped.
     *
     * @return ItemChoice[]
     */
    public function getLines(): array
    {
        return $this->getWrappings() === [] ? [] : $this->saver->lines($this->getQuote());
    }

    /**
     * The settings.
     *
     * @return Config
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * A base price as the shopper reads it.
     *
     * @param float $base
     * @return string
     */
    public function price(float $base): string
    {
        return $this->currency->convertAndFormat($base, false);
    }

    /**
     * Address of a wrapping's picture.
     *
     * @param Wrapping $wrapping
     * @return string
     */
    public function image(Wrapping $wrapping): string
    {
        return $this->media->url($wrapping->image);
    }
}
