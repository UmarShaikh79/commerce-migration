<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\ViewModel;

use CommerceMigration\GiftWrapping\Model\ResourceModel\Wrappings;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Model\Order;

/**
 * The gift options of an order, for its pages.
 */
class OrderOptions implements ArgumentInterface
{
    /** @var Registry */
    private Registry $registry;

    /** @var Wrappings */
    private Wrappings $wrappings;

    /**
     * Constructor.
     *
     * @param Registry $registry Magento's order pages keep the order here.
     * @param Wrappings $wrappings
     */
    public function __construct(Registry $registry, Wrappings $wrappings)
    {
        $this->registry = $registry;
        $this->wrappings = $wrappings;
    }

    /**
     * What the shopper asked for, one line of text each.
     *
     * @return string[]
     */
    public function getLines(): array
    {
        $order = $this->registry->registry('current_order');
        if (!$order instanceof Order) {
            return [];
        }

        $lines = [];
        if ($order->getData('gw_id')) {
            $lines[] = (string) __('Order wrapping: %1', $this->name($order, (int) $order->getData('gw_id')));
        }

        foreach ($order->getAllVisibleItems() as $item) {
            if ($item->getData('gw_id')) {
                $name = $this->name($order, (int) $item->getData('gw_id'));
                $lines[] = (string) __('%1: wrapped in %2', $item->getName(), $name);
            }
        }

        if ($order->getData('gw_allow_gift_receipt')) {
            $lines[] = (string) __('Gift receipt requested');
        }

        if ($order->getData('gw_add_card')) {
            $lines[] = (string) __('Printed card included');
        }

        return $lines;
    }

    /**
     * Name of a design in the order's store view.
     *
     * @param Order $order
     * @param int $wrappingId
     * @return string
     */
    private function name(Order $order, int $wrappingId): string
    {
        $wrapping = $this->wrappings->find($wrappingId, (int) $order->getStoreId());

        return $wrapping === null ? (string) __('a design that was removed') : $wrapping->name;
    }
}
