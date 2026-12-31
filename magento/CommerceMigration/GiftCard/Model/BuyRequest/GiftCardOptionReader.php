<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\BuyRequest;

/**
 * Turns the option ids of GraphQL into the fields the gift card product takes.
 */
class GiftCardOptionReader
{
    private const PREFIX = 'giftcard';
    private const KEYS = [
        'giftcard_amount',
        'custom_giftcard_amount',
        'giftcard_sender_name',
        'giftcard_sender_email',
        'giftcard_recipient_name',
        'giftcard_recipient_email',
        'giftcard_message',
    ];

    /**
     * Read the gift card option reader.
     *
     * @param string[] $selected Ids of chosen options.
     * @param array<string,string> $entered Value by option id.
     * @return array<string, string>
     */
    public function read(array $selected, array $entered): array
    {
        $fields = [];
        foreach ($selected as $uid) {
            $parts = $this->parts($uid);
            if (count($parts) !== 2) {
                continue;
            }

            if ($parts[0] !== 'giftcard_amount') {
                continue;
            }

            $fields['giftcard_amount'] = $parts[1];
        }

        foreach ($entered as $uid => $value) {
            $parts = $this->parts((string) $uid);
            if (count($parts) !== 1) {
                continue;
            }

            if (!in_array($parts[0], self::KEYS, true)) {
                continue;
            }

            $fields[$parts[0]] = (string) $value;
            if ($parts[0] === 'custom_giftcard_amount') {
                $fields['giftcard_amount'] = 'custom';
            }
        }

        return $fields;
    }

    /**
     * Parts the gift card option reader.
     *
     * @param string $uid
     * @return string[] Empty for an option of another product type.
     */
    private function parts(string $uid): array
    {
        $parts = explode('/', (string) base64_decode($uid, true));

        return array_shift($parts) === self::PREFIX ? $parts : [];
    }
}
