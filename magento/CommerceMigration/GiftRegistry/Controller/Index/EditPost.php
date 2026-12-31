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
 * Creates or changes a registry.
 */
class EditPost extends CustomerAction implements HttpPostActionInterface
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
        $registryId = (int) $this->request->getParam('entity_id');

        return $this->change(function (int $customerId) use ($registryId) {
            $this->registries->save($customerId, $registryId, $this->request->getParams());

            return __('You saved this gift registry.');
        }, 'giftregistry/index/index');
    }

    /**
     * Back to the form, so the shopper can put it right.
     *
     * @param string $path
     * @return string
     */
    protected function failurePath(string $path): string
    {
        $registryId = (int) $this->request->getParam('entity_id');

        return $registryId === 0
            ? 'giftregistry/index/edit/type_id/' . (int) $this->request->getParam('type_id')
            : 'giftregistry/index/edit/id/' . $registryId;
    }
}
