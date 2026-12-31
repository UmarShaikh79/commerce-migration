<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface;
use Magento\Framework\DataObject;

/**
 * A file of the APIs.
 */
class Attachment extends DataObject implements AttachmentInterface
{
    /**
     * Get name.
     *
     * @return string
     */
    public function getName(): string
    {
        return (string) $this->getData('name');
    }

    /**
     * Set name.
     *
     * @param string $name
     * @return $this
     */
    public function setName(string $name)
    {
        return $this->setData('name', $name);
    }

    /**
     * Get type.
     *
     * @return string
     */
    public function getType(): string
    {
        return (string) $this->getData('type');
    }

    /**
     * Set type.
     *
     * @param string $type
     * @return $this
     */
    public function setType(string $type)
    {
        return $this->setData('type', $type);
    }

    /**
     * Get base64 encoded data.
     *
     * @return string
     */
    public function getBase64EncodedData(): string
    {
        return (string) $this->getData('base64_encoded_data');
    }

    /**
     * Set base64 encoded data.
     *
     * @param string $data
     * @return $this
     */
    public function setBase64EncodedData(string $data)
    {
        return $this->setData('base64_encoded_data', $data);
    }
}
