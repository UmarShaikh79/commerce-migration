<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * One returntrack as the API shows it, with Commerce's field names.
 */
interface ReturnTrackInterface
{
    /**
     * Value of entity_id.
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Sets entity_id.
     *
     * @param int $entityId
     * @return $this
     */
    public function setEntityId(int $entityId);

    /**
     * Value of rma_entity_id.
     *
     * @return int|null
     */
    public function getRmaEntityId(): ?int;

    /**
     * Sets rma_entity_id.
     *
     * @param int $rmaEntityId
     * @return $this
     */
    public function setRmaEntityId(int $rmaEntityId);

    /**
     * Value of track_number.
     *
     * @return string|null
     */
    public function getTrackNumber(): ?string;

    /**
     * Sets track_number.
     *
     * @param string $trackNumber
     * @return $this
     */
    public function setTrackNumber(string $trackNumber);

    /**
     * Value of carrier_title.
     *
     * @return string|null
     */
    public function getCarrierTitle(): ?string;

    /**
     * Sets carrier_title.
     *
     * @param string $carrierTitle
     * @return $this
     */
    public function setCarrierTitle(string $carrierTitle);

    /**
     * Value of carrier_code.
     *
     * @return string|null
     */
    public function getCarrierCode(): ?string;

    /**
     * Sets carrier_code.
     *
     * @param string $carrierCode
     * @return $this
     */
    public function setCarrierCode(string $carrierCode);
}
