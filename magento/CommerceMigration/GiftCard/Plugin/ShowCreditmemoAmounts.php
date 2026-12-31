<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use Magento\Sales\Api\Data\CreditmemoExtensionFactory;
use Magento\Sales\Api\Data\CreditmemoInterface;
use Magento\Sales\Api\Data\CreditmemoSearchResultInterface;
use Magento\Sales\Api\CreditmemoRepositoryInterface;

/**
 * Shows the gift card amounts of a credit memo in the API.
 */
class ShowCreditmemoAmounts
{
    /** @var CreditmemoExtensionFactory */
    private CreditmemoExtensionFactory $factory;

    /**
     * Constructor.
     *
     * @param CreditmemoExtensionFactory $factory
     */
    public function __construct(CreditmemoExtensionFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Runs after get().
     *
     * @param CreditmemoRepositoryInterface $subject
     * @param CreditmemoInterface $result
     * @return CreditmemoInterface
     */
    public function afterGet(CreditmemoRepositoryInterface $subject, CreditmemoInterface $result)
    {
        $this->attach($result);

        return $result;
    }

    /**
     * Runs after getList().
     *
     * @param CreditmemoRepositoryInterface $subject
     * @param CreditmemoSearchResultInterface $result
     * @return CreditmemoSearchResultInterface
     */
    public function afterGetList(CreditmemoRepositoryInterface $subject, CreditmemoSearchResultInterface $result)
    {
        foreach ($result->getItems() as $item) {
            $this->attach($item);
        }

        return $result;
    }

    /**
     * Attach the show creditmemo amounts.
     *
     * @param CreditmemoInterface $creditmemo
     * @return void
     */
    private function attach(CreditmemoInterface $creditmemo): void
    {
        $extension = $creditmemo->getExtensionAttributes() ?: $this->factory->create();
        $extension->setBaseGiftCardsAmount((float) $creditmemo->getData('base_gift_cards_amount'));
        $extension->setGiftCardsAmount((float) $creditmemo->getData('gift_cards_amount'));
        $creditmemo->setExtensionAttributes($extension);
    }
}
