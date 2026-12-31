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
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;

/**
 * Removes a registry.
 */
class Delete extends CustomerAction implements HttpPostActionInterface
{
    /** @var RegistryService */
    private RegistryService $registries;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param RegistryService $registries
     */
    public function __construct(
        ActionContext $context,
        RegistryService $registries
    ) {
        parent::__construct($context);
        $this->registries = $registries;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        return $this->change(function (int $customerId) {
            $this->registries->delete($customerId, (int) $this->request->getParam('id'));

            return __('You deleted this gift registry.');
        }, 'giftregistry/index/index');
    }
}
