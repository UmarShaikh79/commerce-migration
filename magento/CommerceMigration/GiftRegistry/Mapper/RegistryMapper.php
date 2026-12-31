<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Mapper;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Data\Registrant;
use CommerceMigration\GiftRegistry\Data\Registry;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Turns stored rows into registries, people and wished products, and back.
 */
class RegistryMapper
{
    /** Fields of the event table; every other field of a type is kept with the registry. */
    public const EVENT_FIELDS = ['event_date', 'event_country', 'event_country_region',
        'event_country_region_text', 'event_location'];

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param Json $json
     */
    public function __construct(Json $json)
    {
        $this->json = $json;
    }

    /**
     * A registry from its row joined with the event row.
     *
     * @param array<string,mixed> $row
     * @return Registry
     */
    public function registry(array $row): Registry
    {
        $registry = new Registry();
        $registry->id = (int) $row['entity_id'];
        $registry->typeId = (int) $row['type_id'];
        $registry->customerId = (int) $row['customer_id'];
        $registry->websiteId = (int) $row['website_id'];
        $registry->public = (bool) $row['is_public'];
        $registry->active = (bool) $row['is_active'];
        $registry->key = (string) $row['url_key'];
        $registry->title = (string) $row['title'];
        $registry->message = (string) $row['message'];
        $registry->address = $this->decode($row['shipping_address']);
        $registry->custom = $this->decode($row['custom_values']);
        $registry->createdAt = (string) $row['created_at'];
        foreach (self::EVENT_FIELDS as $field) {
            if (($row[$field] ?? '') !== '') {
                $registry->event[$field] = (string) $row[$field];
            }
        }

        return $registry;
    }

    /**
     * The registry table's row.
     *
     * @param Registry $registry
     * @return array<string, mixed>
     */
    public function row(Registry $registry): array
    {
        return [
            'type_id' => $registry->typeId,
            'customer_id' => $registry->customerId,
            'website_id' => $registry->websiteId,
            'is_public' => (int) $registry->public,
            'is_active' => (int) $registry->active,
            'url_key' => $registry->key,
            'title' => $registry->title,
            'message' => $registry->message,
            'shipping_address' => $this->json->serialize($registry->address),
            'custom_values' => $this->json->serialize($registry->custom),
        ];
    }

    /**
     * A person.
     *
     * @param array<string,mixed> $row
     * @return Registrant
     */
    public function registrant(array $row): Registrant
    {
        $person = new Registrant();
        $person->firstname = (string) $row['firstname'];
        $person->lastname = (string) $row['lastname'];
        $person->email = (string) $row['email'];
        $person->custom = $this->decode($row['custom_values']);

        return $person;
    }

    /**
     * A person's row.
     *
     * @param Registrant $person
     * @param int $registryId
     * @return array<string, mixed>
     */
    public function registrantRow(Registrant $person, int $registryId): array
    {
        return [
            'entity_id' => $registryId,
            'firstname' => $person->firstname,
            'lastname' => $person->lastname,
            'email' => $person->email,
            'custom_values' => $this->json->serialize($person->custom),
        ];
    }

    /**
     * A wished product.
     *
     * @param array<string,mixed> $row
     * @return Item
     */
    public function item(array $row): Item
    {
        $item = new Item();
        $item->id = (int) $row['item_id'];
        $item->registryId = (int) $row['entity_id'];
        $item->productId = (int) $row['product_id'];
        $item->qty = (float) $row['qty'];
        $item->fulfilled = (float) $row['qty_fulfilled'];
        $item->note = (string) $row['note'];
        $item->buyRequest = $this->decode($row['buy_request'] ?? null);

        return $item;
    }

    /**
     * Options as stored.
     *
     * @param array<string,mixed> $values
     * @return string
     */
    public function encode(array $values): string
    {
        return (string) $this->json->serialize($values);
    }

    /**
     * A stored list of values; nothing when empty or unreadable.
     *
     * @param mixed $stored
     * @return array<string, mixed>
     */
    private function decode($stored): array
    {
        if (!is_string($stored)) {
            return [];
        }

        if ($stored === '') {
            return [];
        }

        try {
            $values = $this->json->unserialize($stored);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        return is_array($values) ? $values : [];
    }
}
