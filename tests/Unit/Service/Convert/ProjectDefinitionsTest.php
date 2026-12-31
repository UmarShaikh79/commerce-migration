<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Convert;

use CommerceMigration\Exception\ConvertException;
use CommerceMigration\Service\Convert\ProjectDefinitions;
use PHPUnit\Framework\TestCase;

/**
 * A project adds its own tables, and nothing else.
 */
class ProjectDefinitionsTest extends TestCase
{
    public function testOwnTablesAreAdded(): void
    {
        $merged = $this->merge("cms_page:\n  add_id: [acme_page_extra]\n  translate: {acme_link: page_ref}\n");

        self::assertSame(['cms_page_store', 'acme_page_extra'], $merged['cms_page']['add_id']);
        self::assertSame(['acme_link' => 'page_ref'], $merged['cms_page']['translate']);
    }

    public function testAColumnHoldingEntityIdsCanBeDeclared(): void
    {
        $merged = $this->merge("cms_page:\n  keep: {acme_link: page_id}\n");

        self::assertSame(['acme_link' => 'page_id'], $merged['cms_page']['keep']);
    }

    public function testAnEntityCannotBeInvented(): void
    {
        $this->expectException(ConvertException::class);
        $this->merge("acme_entity:\n  add_id: [x]\n");
    }

    private function merge(string $yaml): array
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'def');
        file_put_contents($file, $yaml);
        try {
            return (new ProjectDefinitions())->merge(
                ['cms_page' => ['id' => 'page_id', 'add_id' => ['cms_page_store']]],
                $file
            );
        } finally {
            unlink($file);
        }
    }
}
