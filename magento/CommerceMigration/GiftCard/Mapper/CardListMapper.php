<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Mapper;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Data\AppliedCardFactory;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * The gift_cards column of carts and orders.
 * Keys: i id, c code, a amount,
 * ba base amount, r returned.
 */
class CardListMapper
{
    private const KEYS = [
        'i' => 'account_id',
        'c' => 'code',
        'a' => 'amount',
        'ba' => 'base_amount',
    ];

    /** Written only when they hold a value. */
    private const OPTIONAL = [
        'authorized' => 'authorized',
        'r' => 'returned',
    ];

    /** @var \CommerceMigration\GiftCard\Data\AppliedCardFactory */
    private AppliedCardFactory $cardFactory;

    /** @var \Magento\Framework\Serialize\Serializer\Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param AppliedCardFactory $cardFactory
     * @param Json $json
     */
    public function __construct(AppliedCardFactory $cardFactory, Json $json)
    {
        $this->cardFactory = $cardFactory;
        $this->json = $json;
    }

    /**
     * A value that cannot be read gives no cards.
     *
     * @param string|null $stored
     * @return AppliedCard[]
     */
    public function read(?string $stored): array
    {
        if (in_array($stored, [null, ''], true)) {
            return [];
        }

        try {
            $rows = $this->json->unserialize($stored);
        } catch (\InvalidArgumentException $exception) {
            return [];
        }

        $cards = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!isset($row['i'], $row['c'])) {
                continue;
            }

            $cards[] = $this->card($row);
        }

        return $cards;
    }

    /**
     * Write.
     *
     * @param AppliedCard[] $cards
     * @return string
     */
    public function write(array $cards): string
    {
        $rows = [];
        foreach ($cards as $card) {
            $row = [];
            foreach (self::KEYS as $short => $key) {
                $row[$short] = $card->getData($key) ?? 0;
            }
            foreach (self::OPTIONAL as $short => $key) {
                if ((float) $card->getData($key) > 0) {
                    $row[$short] = $card->getData($key);
                }
            }

            $rows[] = $row;
        }

        return (string) $this->json->serialize($rows);
    }

    /**
     * Card.
     *
     * @param array $row
     * @return AppliedCard
     */
    private function card(array $row): AppliedCard
    {
        $card = $this->cardFactory->create();
        foreach (self::KEYS + self::OPTIONAL as $short => $key) {
            $card->setData($key, $row[$short] ?? 0);
        }

        return $card;
    }
}
