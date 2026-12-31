<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Test\Unit\Service;

use CommerceMigration\Company\Model\ResourceModel\MethodChoice;
use CommerceMigration\Company\Service\MethodSettings;
use PHPUnit\Framework\TestCase;

/**
 * The admin form saves a method choice only when it sends one.
 */
class MethodSettingsTest extends TestCase
{
    public function testOnlySentKindIsSaved(): void
    {
        $choices = $this->createMock(MethodChoice::class);
        $choices->expects(self::once())->method('save')->with('payment', 3, 2, ['checkmo'], false);

        (new MethodSettings($choices))->save(3, [
            'applicable_payment_method' => '2',
            'available_payment_methods' => ['checkmo'],
            'use_config_payment' => '0',
        ]);
    }

    public function testCompanyWithoutARowFollowsTheStore(): void
    {
        $choices = $this->createMock(MethodChoice::class);
        $choices->method('find')->willReturn([]);

        self::assertSame('1', (new MethodSettings($choices))->values(3)['use_config_shipping']);
    }
}
