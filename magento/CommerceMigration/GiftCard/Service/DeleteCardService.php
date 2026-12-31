<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;

/**
 * Removes gift card accounts; their history goes with them.
 */
class DeleteCardService
{
    /** @var AccountReader */
    private AccountReader $reader;

    /** @var AccountResource */
    private AccountResource $resource;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param AccountResource $resource
     */
    public function __construct(AccountReader $reader, AccountResource $resource)
    {
        $this->reader = $reader;
        $this->resource = $resource;
    }

    /**
     * Delete the delete card service.
     *
     * @param int[] $accountIds
     * @return int How many were removed.
     */
    public function delete(array $accountIds): int
    {
        $count = 0;
        foreach ($accountIds as $accountId) {
            $account = $this->reader->get((int) $accountId);
            if ($account === null) {
                continue;
            }

            $this->resource->delete($account);
            $count++;
        }

        return $count;
    }
}
