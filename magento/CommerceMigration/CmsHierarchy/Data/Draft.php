<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

/**
 * One node as the admin tree sends it for saving.
 */
class Draft
{
    /** @var string */
    public string $key = '';

    /** @var string */
    public string $parentKey = '';

    /** @var int|null */
    public ?int $pageId = null;

    /** @var string */
    public string $label = '';

    /** @var string */
    public string $identifier = '';

    /** @var int */
    public int $sortOrder = 0;

    /** @var array<string, mixed> */
    public array $settings = [];
}
