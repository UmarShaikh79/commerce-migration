<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Etc;

use PHPUnit\Framework\TestCase;

/**
 * A list set in an area file replaces the general one, so each entry has to sit where Magento sets the list.
 */
class DiScopeTest extends TestCase
{
    public function testCartItemTypeIsAddedToTheGeneralList(): void
    {
        $this->assertStringContainsString('CartItemTypeResolver', $this->read('di.xml'));
        $this->assertStringNotContainsString('CartItemTypeResolver', $this->read('graphql/di.xml'));
    }

    public function testCartOptionsAreAddedInEveryAreaMagentoSetsThem(): void
    {
        foreach (['di.xml', 'frontend/di.xml', 'webapi_rest/di.xml', 'webapi_soap/di.xml'] as $file) {
            // the pool hands the item straight back, so a class name in place of an object breaks the cart
            $this->assertStringContainsString(
                '<item name="giftcard" xsi:type="object">CommerceMigration\GiftCard\Helper\CartOptions',
                $this->read($file),
                $file
            );
        }
    }

    private function read(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 3) . '/etc/' . $file);
    }
}
