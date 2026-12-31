<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api\Data;

/**
 * A file sent to or read from the APIs.
 */
interface AttachmentInterface
{
    /**
     * Get name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Set name.
     *
     * @param string $name
     * @return $this
     */
    public function setName(string $name);

    /**
     * Get type.
     *
     * @return string
     */
    public function getType(): string;

    /**
     * Set type.
     *
     * @param string $type
     * @return $this
     */
    public function setType(string $type);

    /**
     * Get base64 encoded data.
     *
     * @return string
     */
    public function getBase64EncodedData(): string;

    /**
     * Set base64 encoded data.
     *
     * @param string $data
     * @return $this
     */
    public function setBase64EncodedData(string $data);
}
