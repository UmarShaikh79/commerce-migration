<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Item;

use CommerceMigration\MultipleWishlist\Controller\AbstractAccountAction;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Service\ItemTransfer;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use Psr\Log\LoggerInterface;

/**
 * Moves or copies the selected items to another list.
 */
class Transfer extends AbstractAccountAction implements HttpPostActionInterface
{
    private ItemTransfer $transfer;

    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        Validator $formKeys,
        WishlistHelper $helper,
        LoggerInterface $logger,
        ItemTransfer $transfer
    ) {
        parent::__construct($context, $customerSession, $config, $formKeys, $helper, $logger);
        $this->transfer = $transfer;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function (): array {
            $target = (int) $this->getRequest()->getParam('target_id');
            $copy = $this->getRequest()->getParam('mode') === 'copy';
            $quantities = (array) $this->getRequest()->getParam('qty');
            $names = [];
            foreach ((array) $this->getRequest()->getParam('items') as $itemId) {
                $qty = (float) ($quantities[$itemId] ?? 0);
                $names[] = $copy
                    ? $this->transfer->copy($this->customerId(), (int) $itemId, $target, $qty)
                    : $this->transfer->move($this->customerId(), (int) $itemId, $target, $qty);
            }

            if ($names === []) {
                throw new \CommerceMigration\MultipleWishlist\Exception\WishlistException(__('Select items first.'));
            }

            $message = $copy ? __('Copied: %1.', implode(', ', $names)) : __('Moved: %1.', implode(', ', $names));

            return [(string) $message, $target];
        });
    }
}
