<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Data;

/**
 * One block to show.
 */
class Block
{
    /** @var int */
    public int $id;

    /** @var string */
    public string $content;

    /**
     * Constructor.
     *
     * @param int $id
     * @param string $content
     */
    public function __construct(int $id, string $content)
    {
        $this->id = $id;
        $this->content = $content;
    }
}
