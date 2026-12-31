<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Cart;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use Magento\Checkout\Model\Session;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * The gift card box of the cart page.
 */
class GiftCard extends Template
{
    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \CommerceMigration\GiftCard\Mapper\CardListMapper */
    private CardListMapper $listMapper;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $checkoutSession
     * @param CardListMapper $listMapper
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $checkoutSession,
        CardListMapper $listMapper,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->checkoutSession = $checkoutSession;
        $this->listMapper = $listMapper;
    }

    /**
     * Get applied cards.
     *
     * @return AppliedCard[]
     */
    public function getCards(): array
    {
        return $this->listMapper->read($this->checkoutSession->getQuote()->getData('gift_cards'));
    }
}
