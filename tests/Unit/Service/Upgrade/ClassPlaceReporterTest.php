<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\ResourceModel\Upgrade\ClassPlaceResource;
use CommerceMigration\Service\Store\ProjectClassFinder;
use CommerceMigration\Service\Upgrade\ClassPlaceReporter;
use PHPUnit\Framework\TestCase;

class ClassPlaceReporterTest extends TestCase
{
    public function testMissingClassesAreListedWithTheirPlaces(): void
    {
        $text = '{{widget type="Acme\\Gone\\Block\\Lister" template="a.phtml"}}'
            . ' {{block class="Acme\\Here\\block\\Box"}}';
        $record = tempnam(sys_get_temp_dir(), 'places');
        $finder = $this->createMock(ProjectClassFinder::class);
        $finder->expects($this->once())->method('missing')
            ->with('project', ['Acme\\Gone\\Block\\Lister', 'Acme\\Here\\block\\Box'])
            ->willReturn(['Acme\\Gone\\Block\\Lister']);

        (new ClassPlaceReporter($finder))->execute($this->resource($text), 'project', $record, static fn () => null);

        $this->assertSame("Acme\\Gone\\Block\\Lister\tcms_block.content\t1\n", file_get_contents($record));
        unlink($record);
    }

    private function resource(string $content): ClassPlaceResource
    {
        $database = $this->createMock(ConvertDatabase::class);
        $database->method('name')->willReturnCallback(static fn (string $name): string => $name);
        $database->method('hasTable')->willReturnCallback(static fn (string $table): bool => $table === 'cms_block');
        $database->method('columns')->willReturn(['content' => []]);
        $statement = $this->createMock(\PDOStatement::class);
        $statement->method('getIterator')->willReturn(new \ArrayIterator([['v' => $content]]));
        $database->method('rows')->willReturn($statement);

        return new ClassPlaceResource($database);
    }
}
