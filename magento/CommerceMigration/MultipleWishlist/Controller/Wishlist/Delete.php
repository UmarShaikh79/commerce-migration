<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Wishlist;

use CommerceMigration\MultipleWishlist\Controller\AbstractAccountAction;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Service\ListService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use Psr\Log\LoggerInterface;

/**
 * Deletes a list and its items.
 */
class Delete extends AbstractAccountAction implements HttpPostActionInterface
{
    private ListService $lists;

    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        Validator $formKeys,
        WishlistHelper $helper,
        LoggerInterface $logger,
        ListService $lists
    ) {
        parent::__construct($context, $customerSession, $config, $formKeys, $helper, $logger);
        $this->lists = $lists;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function (): array {
            $this->lists->delete($this->customerId(), (int) $this->getRequest()->getParam('wishlist_id'));

            return [(string) __('The wish list was deleted.'), null];
        });
    }
}
