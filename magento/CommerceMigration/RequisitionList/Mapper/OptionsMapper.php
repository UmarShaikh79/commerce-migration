<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Mapper;

use Magento\Framework\Serialize\Serializer\Json;

/**
 * Turns the choices made on a product into the stored options text, and back.
 */
class OptionsMapper
{
    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param Json $json
     */
    public function __construct(
        Json $json
    ) {
        $this->json = $json;
    }

    /** What describes the choice. Everything else in a request belongs to the page that sent it. */
    private const KEYS = [
        'super_attribute',
        'bundle_option',
        'bundle_option_qty',
        'options',
        'links',
        'selected_configurable_option',
        'giftcard_amount',
        'custom_giftcard_amount',
        'giftcard_sender_name',
        'giftcard_sender_email',
        'giftcard_recipient_name',
        'giftcard_recipient_email',
        'giftcard_message',
    ];

    /**
     * Keep only the choices of a request.
     *
     * @param array<string,mixed> $request
     * @return array<string, mixed>
     */
    public function choices(array $request = []): array
    {
        return array_filter(array_intersect_key($request, array_flip(self::KEYS)));
    }

    /**
     * The options text of an item.
     *
     * @param int $productId
     * @param float $qty
     * @param array<string,mixed> $choices
     * @return string
     */
    public function toText(int $productId, float $qty, array $choices = []): string
    {
        $request = ['product' => (string) $productId, 'qty' => (string) $qty] + $choices;

        return (string) $this->json->serialize(['info_buyRequest' => $request]);
    }

    /**
     * The choices stored in an options text. Text that cannot be read holds none.
     *
     * @param string $text
     * @return array<string, mixed>
     */
    public function fromText(string $text): array
    {
        if ($text === '') {
            return [];
        }

        try {
            $options = $this->json->unserialize($text);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        if (!is_array($options)) {
            return [];
        }

        return $this->choices((array) ($options['info_buyRequest'] ?? []));
    }
}
