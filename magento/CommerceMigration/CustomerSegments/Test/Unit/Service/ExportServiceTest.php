<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Test\Unit\Service;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Membership;
use CommerceMigration\CustomerSegments\Service\ExportService;
use PHPUnit\Framework\TestCase;

/**
 * The customer file.
 */
class ExportServiceTest extends TestCase
{
    /**
     * @return void
     */
    public function testFormulasAreWrittenAsText(): void
    {
        $membership = $this->createMock(Membership::class);
        $membership->method('customers')->willReturn([['entity_id' => 3, 'firstname' => '=1+1', 'lastname' => 'a"b']]);

        $csv = (new ExportService($membership))->csv(1);

        self::assertStringContainsString('"3","\'=1+1","a""b"', $csv);
    }
}
