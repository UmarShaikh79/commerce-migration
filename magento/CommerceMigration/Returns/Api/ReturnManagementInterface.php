<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api;

/**
 * The returns of the store, at the addresses Commerce used.
 */
interface ReturnManagementInterface
{
    /**
     * One return.
     *
     * @param int $id
     * @return \CommerceMigration\Returns\Api\Data\ReturnInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function get(int $id);

    /**
     * Returns that match.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\Returns\Api\Data\ReturnSearchResultsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function search(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Opens a return, or changes the statuses and quantities of one.
     *
     * @param \CommerceMigration\Returns\Api\Data\ReturnInterface $rmaDataObject
     * @param int $id
     * @return \CommerceMigration\Returns\Api\Data\ReturnInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(\CommerceMigration\Returns\Api\Data\ReturnInterface $rmaDataObject, int $id = 0);

    /**
     * Removes a return.
     *
     * @param int $id
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function delete(int $id);

    /**
     * Writes into the history.
     *
     * @param int $id
     * @param \CommerceMigration\Returns\Api\Data\ReturnCommentInterface $data
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function addComment(int $id, \CommerceMigration\Returns\Api\Data\ReturnCommentInterface $data);

    /**
     * The history.
     *
     * @param int $id
     * @return \CommerceMigration\Returns\Api\Data\ReturnCommentInterface[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function comments(int $id): array;

    /**
     * The parcels.
     *
     * @param int $id
     * @return \CommerceMigration\Returns\Api\Data\ReturnTrackInterface[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function tracks(int $id): array;

    /**
     * Adds a tracking number.
     *
     * @param int $id
     * @param \CommerceMigration\Returns\Api\Data\ReturnTrackInterface $track
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function addTrack(int $id, \CommerceMigration\Returns\Api\Data\ReturnTrackInterface $track);

    /**
     * Removes a tracking number.
     *
     * @param int $id
     * @param int $trackId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function removeTrack(int $id, int $trackId);
}
