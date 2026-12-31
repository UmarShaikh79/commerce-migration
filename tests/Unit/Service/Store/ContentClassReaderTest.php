<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Store;

use CommerceMigration\Service\Store\ContentClassReader;
use PHPUnit\Framework\TestCase;

/**
 * Block and widget directives name the classes a page needs.
 */
final class ContentClassReaderTest extends TestCase
{
    public function testReadsBlocksAndWidgetsOnce(): void
    {
        $contents = [
            '<div>{{block class="Vendor\Blog\Block\Posts" count="3"}}</div>',
            '{{widget type="Vendor\\\\Slider\\\\Block\\\\Slider" id="1"}} {{block class="Vendor\Blog\Block\Posts"}}',
            '<p class="plain">no directive</p>',
        ];

        self::assertSame(
            ['Vendor\Blog\Block\Posts', 'Vendor\Slider\Block\Slider'],
            (new ContentClassReader())->execute($contents)
        );
    }
}
