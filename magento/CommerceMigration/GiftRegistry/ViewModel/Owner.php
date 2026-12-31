<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\ViewModel;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\Config;
use CommerceMigration\GiftRegistry\Service\ItemService;
use CommerceMigration\GiftRegistry\Service\Mailer;
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Customer\Model\Session;
use Magento\Directory\Model\ResourceModel\Country\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the owner's pages and the "add to registry" boxes show.
 */
class Owner implements ArgumentInterface
{
    /** @var Session */
    private Session $session;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var RegistryService */
    private RegistryService $registries;

    /** @var ItemService */
    private ItemService $items;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var Config */
    private Config $config;

    /** @var CollectionFactory */
    private CollectionFactory $countries;

    /** @var FormKey */
    private FormKey $formKey;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param RequestInterface $request
     * @param RegistryService $registries
     * @param ItemService $items
     * @param Mailer $mailer
     * @param Config $config
     * @param CollectionFactory $countries
     * @param FormKey $formKey
     */
    public function __construct(
        Session $session,
        RequestInterface $request,
        RegistryService $registries,
        ItemService $items,
        Mailer $mailer,
        Config $config,
        CollectionFactory $countries,
        FormKey $formKey
    ) {
        $this->session = $session;
        $this->request = $request;
        $this->registries = $registries;
        $this->items = $items;
        $this->mailer = $mailer;
        $this->config = $config;
        $this->countries = $countries;
        $this->formKey = $formKey;
    }

    /**
     * The settings.
     *
     * @return Config
     */
    public function getConfig(): Config
    {
        return $this->config;
    }

    /**
     * The customer's registries.
     *
     * @return Registry[]
     */
    public function getRegistries(): array
    {
        if (!$this->config->isEnabled()) {
            return [];
        }

        if (!$this->session->isLoggedIn()) {
            return [];
        }

        return $this->registries->ofCustomer((int) $this->session->getCustomerId());
    }

    /**
     * The registry the address names, when it is the customer's.
     *
     * @return Registry|null
     */
    public function getRegistry(): ?Registry
    {
        try {
            return $this->registries->own(
                (int) $this->session->getCustomerId(),
                (int) $this->request->getParam('id')
            );
        } catch (RegistryException $exception) {
            return null;
        }
    }

    /**
     * Types to choose from.
     *
     * @return array<int, Type>
     */
    public function getListedTypes(): array
    {
        return $this->registries->listedTypes();
    }

    /**
     * The type of the form.
     *
     * @param Registry|null $registry
     * @return Type|null
     */
    public function getType(?Registry $registry): ?Type
    {
        $typeId = $registry === null ? (int) $this->request->getParam('type_id') : $registry->typeId;

        return $this->registries->types()[$typeId] ?? null;
    }

    /**
     * The wished products.
     *
     * @param Registry $registry
     * @return Item[]
     */
    public function getItems(Registry $registry): array
    {
        return $this->items->all($registry);
    }

    /**
     * Name of a wished product.
     *
     * @param Item $item
     * @return string
     */
    public function getProductName(Item $item): string
    {
        $product = $this->items->product($item);

        return $product === null ? (string) __('A product no longer sold') : (string) $product->getName();
    }

    /**
     * The shared link.
     *
     * @param Registry $registry
     * @return string
     */
    public function getLink(Registry $registry): string
    {
        return $this->mailer->link($registry);
    }

    /**
     * Countries by code.
     *
     * @return array<string, string>
     */
    public function getCountries(): array
    {
        $countries = [];
        foreach ($this->countries->create()->loadByStore()->toOptionArray(false) as $option) {
            $countries[(string) $option['value']] = (string) $option['label'];
        }

        return $countries;
    }

    /**
     * The shopper's name, offered as the sender.
     *
     * @return string
     */
    public function getSenderName(): string
    {
        return (string) $this->session->getCustomer()->getName();
    }

    /**
     * The token a form must carry.
     *
     * @return string
     */
    public function getFormKey(): string
    {
        return $this->formKey->getFormKey();
    }

    /**
     * A request value.
     *
     * @param string $name
     * @return string
     */
    public function getParam(string $name): string
    {
        return (string) $this->request->getParam($name);
    }
}
