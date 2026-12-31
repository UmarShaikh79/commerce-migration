<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Types;
use Magento\Framework\Math\Random;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A customer's own registries: only the owner may change one.
 */
class RegistryService
{
    /** @var Registries */
    private Registries $registries;

    /** @var Types */
    private Types $types;

    /** @var RegistryBuilder */
    private RegistryBuilder $builder;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var Random */
    private Random $random;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param Registries $registries
     * @param Types $types
     * @param RegistryBuilder $builder
     * @param Mailer $mailer
     * @param Random $random
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        Registries $registries,
        Types $types,
        RegistryBuilder $builder,
        Mailer $mailer,
        Random $random,
        StoreManagerInterface $stores
    ) {
        $this->registries = $registries;
        $this->types = $types;
        $this->builder = $builder;
        $this->mailer = $mailer;
        $this->random = $random;
        $this->stores = $stores;
    }

    /**
     * Types a customer may choose, with the current store's labels.
     *
     * @return array<int, Type>
     */
    public function listedTypes(): array
    {
        return array_filter($this->types(), static fn (Type $type): bool => $type->listed);
    }

    /**
     * Every type with the current store's labels.
     *
     * @return array<int, Type>
     */
    public function types(): array
    {
        return $this->types->all((int) $this->stores->getStore()->getId());
    }

    /**
     * The customer's registries on this website.
     *
     * @param int $customerId
     * @return Registry[]
     */
    public function ofCustomer(int $customerId): array
    {
        return $this->registries->ofCustomer($customerId, $this->websiteId());
    }

    /**
     * A registry of the customer's own.
     *
     * @param int $customerId
     * @param int $registryId
     * @return Registry
     * @throws RegistryException
     */
    public function own(int $customerId, int $registryId): Registry
    {
        $registry = $this->registries->find($registryId);
        if ($registry === null) {
            throw new RegistryException(__('The registry was not found.'));
        }

        if ($registry->customerId !== $customerId) {
            throw new RegistryException(__('The registry was not found.'));
        }

        return $registry;
    }

    /**
     * Creates or changes a registry; a new one is announced to the owner.
     *
     * @param int $customerId
     * @param int $registryId Zero for a new one.
     * @param array<string,mixed> $form
     * @return int
     * @throws RegistryException
     */
    public function save(int $customerId, int $registryId, array $form): int
    {
        $registry = $registryId === 0 ? new Registry() : $this->own($customerId, $registryId);
        $typeId = $registryId === 0 ? (int) ($form['type_id'] ?? 0) : $registry->typeId;
        $types = $registryId === 0 ? $this->listedTypes() : $this->types();
        if (!isset($types[$typeId])) {
            throw new RegistryException(__('Choose a type of registry.'));
        }

        if ($registryId === 0) {
            $registry->customerId = $customerId;
            $registry->websiteId = $this->websiteId();
            $registry->key = $this->random->getRandomString(32);
            $form['is_active'] = 1;
        }

        $id = $this->registries->save($this->builder->fill($registry, $types[$typeId], $form));
        if ($registryId === 0) {
            $registry->id = $id;
            $this->mailer->created($registry);
        }

        return $id;
    }

    /**
     * Removes one of the customer's registries.
     *
     * @param int $customerId
     * @param int $registryId
     * @return void
     * @throws RegistryException
     */
    public function delete(int $customerId, int $registryId): void
    {
        $this->own($customerId, $registryId);
        $this->registries->delete($registryId);
    }

    /**
     * The website of the current store.
     *
     * @return int
     */
    private function websiteId(): int
    {
        return (int) $this->stores->getStore()->getWebsiteId();
    }
}
