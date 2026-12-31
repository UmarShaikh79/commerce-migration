<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Product\Attribute\Backend;

use CommerceMigration\GiftCard\Model\ResourceModel\Amounts as AmountsResource;
use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;
use Magento\Framework\Exception\LocalizedException;

/**
 * Loads and saves the amounts with the product.
 */
class Amounts extends AbstractBackend
{
    /** @var AmountsResource */
    private AmountsResource $amounts;

    /**
     * Constructor.
     *
     * @param AmountsResource $amounts
     */
    public function __construct(AmountsResource $amounts)
    {
        $this->amounts = $amounts;
    }

    /**
     * Runs after load().
     *
     * @param \Magento\Framework\DataObject $object
     * @return $this
     */
    public function afterLoad($object)
    {
        $object->setData($this->getAttribute()->getAttributeCode(), $this->amounts->rows((int) $object->getId()));

        return $this;
    }

    /**
     * Validate the amounts.
     *
     * @param \Magento\Framework\DataObject $object
     * @return bool
     * @throws LocalizedException
     */
    public function validate($object)
    {
        $seen = [];
        foreach ($this->rows($object) ?? [] as $row) {
            if (!is_numeric($row['value'] ?? null)) {
                throw new LocalizedException(__('A gift card amount must be more than zero.'));
            }

            if ((float) $row['value'] <= 0) {
                throw new LocalizedException(__('A gift card amount must be more than zero.'));
            }

            $key = (int) ($row['website_id'] ?? 0) . ':' . (float) $row['value'];
            if (isset($seen[$key])) {
                throw new LocalizedException(__('The same gift card amount is entered twice.'));
            }

            $seen[$key] = true;
        }

        return true;
    }

    /**
     * Runs after save().
     *
     * @param \Magento\Framework\DataObject $object
     * @return $this
     */
    public function afterSave($object)
    {
        $rows = $this->rows($object);
        if ($rows === null) {
            return $this;
        }

        $this->amounts->replace((int) $object->getId(), (int) $this->getAttribute()->getId(), $rows);

        return $this;
    }

    /**
     * Null when the save did not carry the amounts, so they stay as they are.
     *
     * @param \Magento\Framework\DataObject $object
     * @return array<int, array<string, mixed>>|null
     */
    private function rows($object): ?array
    {
        $value = $object->getData($this->getAttribute()->getAttributeCode());
        if (!is_array($value)) {
            return $value === '' ? [] : null;
        }

        return array_values(array_filter($value, static function ($row) {
            return is_array($row) && empty($row['delete']) && ($row['value'] ?? '') !== '';
        }));
    }
}
