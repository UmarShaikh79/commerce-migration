<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use Magento\Sales\Api\Data\InvoiceExtensionFactory;
use Magento\Sales\Api\Data\InvoiceInterface;
use Magento\Sales\Api\Data\InvoiceSearchResultInterface;
use Magento\Sales\Api\InvoiceRepositoryInterface;

/**
 * Shows the gift card amounts of an invoice in the API.
 */
class ShowInvoiceAmounts
{
    /** @var InvoiceExtensionFactory */
    private InvoiceExtensionFactory $factory;

    /**
     * Constructor.
     *
     * @param InvoiceExtensionFactory $factory
     */
    public function __construct(InvoiceExtensionFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Runs after get().
     *
     * @param InvoiceRepositoryInterface $subject
     * @param InvoiceInterface $result
     * @return InvoiceInterface
     */
    public function afterGet(InvoiceRepositoryInterface $subject, InvoiceInterface $result)
    {
        $this->attach($result);

        return $result;
    }

    /**
     * Runs after getList().
     *
     * @param InvoiceRepositoryInterface $subject
     * @param InvoiceSearchResultInterface $result
     * @return InvoiceSearchResultInterface
     */
    public function afterGetList(InvoiceRepositoryInterface $subject, InvoiceSearchResultInterface $result)
    {
        foreach ($result->getItems() as $item) {
            $this->attach($item);
        }

        return $result;
    }

    /**
     * Attach the show invoice amounts.
     *
     * @param InvoiceInterface $invoice
     * @return void
     */
    private function attach(InvoiceInterface $invoice): void
    {
        $extension = $invoice->getExtensionAttributes() ?: $this->factory->create();
        $extension->setBaseGiftCardsAmount((float) $invoice->getData('base_gift_cards_amount'));
        $extension->setGiftCardsAmount((float) $invoice->getData('gift_cards_amount'));
        $invoice->setExtensionAttributes($extension);
    }
}
