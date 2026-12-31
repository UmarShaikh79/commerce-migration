<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Data;

/**
 * What one side changed in a quote.
 */
class QuoteEdit
{
    /** @var array<int, float> */
    private array $quantities;

    /** @var int[] */
    private array $removed;

    /** @var string */
    private string $sku;

    /** @var float */
    private float $skuQty;

    /** @var string */
    private string $comment;

    /** @var array<int, array{name: string, content: string}> */
    private array $files;

    /** @var int */
    private int $addressId;

    /**
     * Constructor.
     *
     * @param array<int,float> $quantities Item id to quantity.
     * @param int[] $removed
     * @param string $sku
     * @param float $skuQty
     * @param string $comment
     * @param array<int,array{name:string,content:string}> $files
     * @param int $addressId
     */
    public function __construct(
        array $quantities = [],
        array $removed = [],
        string $sku = '',
        float $skuQty = 0.0,
        string $comment = '',
        array $files = [],
        int $addressId = 0
    ) {
        $this->quantities = $quantities;
        $this->removed = $removed;
        $this->sku = $sku;
        $this->skuQty = $skuQty;
        $this->comment = $comment;
        $this->files = $files;
        $this->addressId = $addressId;
    }

    /**
     * Get quantities.
     *
     * @return array<int, float>
     */
    public function getQuantities(): array
    {
        return $this->quantities;
    }

    /**
     * Get removed.
     *
     * @return int[]
     */
    public function getRemoved(): array
    {
        return $this->removed;
    }

    /**
     * Get sku.
     *
     * @return string
     */
    public function getSku(): string
    {
        return $this->sku;
    }

    /**
     * Get sku qty.
     *
     * @return float
     */
    public function getSkuQty(): float
    {
        return $this->skuQty;
    }

    /**
     * Get comment.
     *
     * @return string
     */
    public function getComment(): string
    {
        return $this->comment;
    }

    /**
     * Get files.
     *
     * @return array<int, array{name: string, content: string}>
     */
    public function getFiles(): array
    {
        return $this->files;
    }

    /**
     * Get address id.
     *
     * @return int
     */
    public function getAddressId(): int
    {
        return $this->addressId;
    }
}
