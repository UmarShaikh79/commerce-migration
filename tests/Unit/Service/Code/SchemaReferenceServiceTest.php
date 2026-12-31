<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Code\DiffWriter;
use CommerceMigration\Service\Code\SchemaReferenceService;
use PHPUnit\Framework\TestCase;

/**
 * A foreign key on row_id is repointed only for tables where the column type stays the same.
 */
final class SchemaReferenceServiceTest extends TestCase
{
    private const FILE = 'app/code/Acme/Note/etc/db_schema.xml';

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/schema-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/' . dirname(self::FILE), 0700, true);
    }

    public function testAProductKeyIsRepointedAcrossLines(): void
    {
        $done = $this->propose($this->constraint('catalog_product_entity'));

        self::assertSame(['changed 1 references in ' . self::FILE], $done);
        $patch = (string) file_get_contents((glob($this->root . '/patches/*') ?: [''])[0]);
        self::assertStringContainsString('referenceColumn="entity_id"', $patch);
    }

    public function testACmsKeyIsLeftToAPerson(): void
    {
        $done = $this->propose($this->constraint('cms_page'));

        self::assertStringStartsWith('by hand ' . self::FILE, $done[0]);
        self::assertDirectoryDoesNotExist($this->root . '/patches');
    }

    private function constraint(string $table): string
    {
        return "<schema>\n<table name=\"acme_note\">\n<constraint xsi:type=\"foreign\" referenceId=\"A\"\n"
            . "    table=\"acme_note\" column=\"owner_id\"\n    referenceTable=\"" . $table . "\"\n"
            . "    referenceColumn=\"row_id\"/>\n</table>\n</schema>\n";
    }

    private function propose(string $xml): array
    {
        $xml = str_replace('<schema>', '<schema xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">', $xml);
        file_put_contents($this->root . '/' . self::FILE, $xml);
        $finding = (new AssessFinding())->setRuleId('custom.schema.reference')->setLocations([self::FILE . ':6']);
        $assessment = new Assessment();
        $assessment->setFindings([$finding]);
        $service = new SchemaReferenceService(new ProjectFiles(), new DiffWriter());

        return $service->execute($this->root, $assessment, $this->root . '/patches');
    }
}
