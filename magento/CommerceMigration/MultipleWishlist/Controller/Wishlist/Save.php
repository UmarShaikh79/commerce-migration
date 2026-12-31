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
 * Creates a list, or renames one and sets its visibility.
 */
class Save extends AbstractAccountAction implements HttpPostActionInterface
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
            $id = (int) $this->getRequest()->getParam('wishlist_id');
            $name = (string) $this->getRequest()->getParam('name');
            $public = (bool) $this->getRequest()->getParam('visibility');
            if ($id > 0) {
                $this->lists->update($this->customerId(), $id, $name, $public);

                return [(string) __('The wish list was saved.'), $id];
            }

            $id = $this->lists->create($this->customerId(), $name, $public);

            return [(string) __('Wish list "%1" was saved.', trim($name)), $id];
        });
    }
}
