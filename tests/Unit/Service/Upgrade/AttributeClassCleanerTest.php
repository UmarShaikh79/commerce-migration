<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Data\Upgrade\ClassReference;
use CommerceMigration\ResourceModel\Upgrade\ClassReferenceResource;
use CommerceMigration\Service\Store\ProjectClassFinder;
use CommerceMigration\Service\Upgrade\AttributeClassCleaner;
use PHPUnit\Framework\TestCase;

/**
 * Missing Magento classes are cleared and recorded; other vendors' wait for approval.
 */
class AttributeClassCleanerTest extends TestCase
{
    private string $record;

    protected function setUp(): void
    {
        $this->record = sys_get_temp_dir() . '/cleared-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        if (is_file($this->record)) {
            unlink($this->record);
        }
    }

    public function testMissingMagentoClassIsRecordedAndCleared(): void
    {
        $gone = $this->reference(5, 'Magento\\Gone\\Source');
        $resource = $this->resource([$gone, $this->reference(6, 'Magento\\Here\\Source')]);
        $resource->expects(self::once())->method('replace')->with($gone, 'Magento\\Eav\\Model\\Entity\\Attribute\\Source\\Table');

        self::assertTrue($this->clean($resource, ['Magento\\Gone\\Source'], false));
        self::assertStringContainsString("eav_attribute\t5\tsource_model", (string) file_get_contents($this->record));
    }

    public function testAnotherVendorStopsUntilApproved(): void
    {
        $resource = $this->resource([$this->reference(5, 'Acme\\Gone'), $this->reference(6, 'Magento\\Gone')]);
        $resource->expects(self::never())->method('replace');

        self::assertFalse($this->clean($resource, ['Acme\\Gone', 'Magento\\Gone'], false));
    }

    public function testApprovedClearsBoth(): void
    {
        $resource = $this->resource([$this->reference(5, 'Acme\\Gone'), $this->reference(6, 'Magento\\Gone')]);
        $resource->expects(self::exactly(2))->method('replace');

        self::assertTrue($this->clean($resource, ['Acme\\Gone', 'Magento\\Gone'], true));
    }

    private function clean(ClassReferenceResource $resource, array $missing, bool $approved): bool
    {
        $finder = $this->createMock(ProjectClassFinder::class);
        $finder->method('missing')->willReturn($missing);

        return (new AttributeClassCleaner($finder))->execute($resource, '/project', $approved, $this->record, fn () => null);
    }

    private function resource(array $references): ClassReferenceResource
    {
        $resource = $this->createMock(ClassReferenceResource::class);
        $resource->method('references')->willReturn($references);

        return $resource;
    }

    private function reference(int $id, string $class): ClassReference
    {
        $reference = new ClassReference();
        $reference->setTable('eav_attribute')->setColumn('source_model')->setAttributeId($id)->setClassName($class)->setInput('select');

        return $reference;
    }
}
