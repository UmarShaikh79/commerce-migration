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
 * Adds a product by its SKU.
 */
class AddItem extends CustomerAction implements HttpPostActionInterface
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
        $registryId = (int) $this->request->getParam('registry_id');

        return $this->change(function (int $customerId) use ($registryId) {
            $this->items->addSku(
                $this->registries->own($customerId, $registryId),
                (string) $this->request->getParam('sku'),
                (float) $this->request->getParam('qty', 1)
            );

            return __('The product has been added to the gift registry.');
        }, 'giftregistry/index/items', ['id' => $registryId]);
    }
}
