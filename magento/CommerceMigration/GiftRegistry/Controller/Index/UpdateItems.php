<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Index;

use CommerceMigration\GiftRegistry\Controller\ActionContext;
use CommerceMigration\GiftRegistry\Controller\CustomerAction;
use CommerceMigration\GiftRegistry\Service\ItemService;
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Changes quantities and notes, and removes items.
 */
class UpdateItems extends CustomerAction implements HttpPostActionInterface
{
    /** @var RegistryService */
    private RegistryService $registries;

    /** @var ItemService */
    private ItemService $items;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param RegistryService $registries
     * @param ItemService $items
     */
    public function __construct(
        ActionContext $context,
        RegistryService $registries,
        ItemService $items
    ) {
        parent::__construct($context);
        $this->registries = $registries;
        $this->items = $items;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $registryId = (int) $this->request->getParam('id');

        return $this->change(function (int $customerId) use ($registryId) {
            $registry = $this->registries->own($customerId, $registryId);
            $this->items->update($registry, (array) $this->request->getParam('items', []));

            return __('You updated the gift registry items.');
        }, 'giftregistry/index/items', ['id' => $registryId]);
    }
}
