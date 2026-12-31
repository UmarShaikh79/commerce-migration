<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnTrackInterface;
use Magento\Framework\DataObject;

/**
 * ReturnTrack of the API.
 */
class ReturnTrackData extends DataObject implements ReturnTrackInterface
{
    /**
     * @inheritDoc
     */
    public function getEntityId(): ?int
    {
        $value = $this->getData('entity_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setEntityId(int $entityId)
    {
        return $this->setData('entity_id', $entityId);
    }

    /**
     * @inheritDoc
     */
    public function getRmaEntityId(): ?int
    {
        $value = $this->getData('rma_entity_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setRmaEntityId(int $rmaEntityId)
    {
        return $this->setData('rma_entity_id', $rmaEntityId);
    }

    /**
     * @inheritDoc
     */
    public function getTrackNumber(): ?string
    {
        $value = $this->getData('track_number');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setTrackNumber(string $trackNumber)
    {
        return $this->setData('track_number', $trackNumber);
    }

    /**
     * @inheritDoc
     */
    public function getCarrierTitle(): ?string
    {
        $value = $this->getData('carrier_title');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCarrierTitle(string $carrierTitle)
    {
        return $this->setData('carrier_title', $carrierTitle);
    }

    /**
     * @inheritDoc
     */
    public function getCarrierCode(): ?string
    {
        $value = $this->getData('carrier_code');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCarrierCode(string $carrierCode)
    {
        return $this->setData('carrier_code', $carrierCode);
    }
}
