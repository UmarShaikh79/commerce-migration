<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\GraphQl;

use Magento\Framework\GraphQl\Exception\GraphQlInputException;

/**
 * Ids as GraphQL carries them.
 */
class Uid
{
    public function encode($id): string
    {
        return base64_encode((string) $id);
    }

    public function text(string $uid): string
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- ids travel as base64, as in Commerce
        return (string) base64_decode($uid, true);
    }

    /**
     * @param string $uid
     * @return int
     * @throws GraphQlInputException
     */
    public function decode(string $uid): int
    {
        $id = $this->text($uid);
        if (preg_match('/^\d+$/', $id) !== 1) {
            throw new GraphQlInputException(__('The id "%1" is not valid.', $uid));
        }

        return (int) $id;
    }
}
