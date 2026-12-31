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
use CommerceMigration\Service\Code\UnusedReferenceService;
use PHPUnit\Framework\TestCase;

/**
 * The patch removes whole entries and leaves a file that still parses.
 */
final class UnusedReferenceServiceTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/unused-' . bin2hex(random_bytes(4));
        mkdir($this->root, 0700, true);
        file_put_contents($this->root . '/composer.json', "{\n  \"require\": {\n    \"php\": \"*\",\n"
            . "    \"magento/module-staging\": \"*\"\n  }\n}\n");
        file_put_contents($this->root . '/module.xml', "<config>\n  <module name=\"A_B\">\n    <sequence>\n"
            . "      <module name=\"Magento_Reward\"/>\n    </sequence>\n  </module>\n</config>\n");
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_merge(glob($this->root . '/patches/*') ?: [], glob($this->root . '/*.*')));
        is_dir($this->root . '/patches') && rmdir($this->root . '/patches');
        rmdir($this->root);
    }

    public function testThePatchesApplyAndParse(): void
    {
        $finding = (new AssessFinding())->setRuleId('custom.dependency.unused')
            ->setLocations(['composer.json:4', 'module.xml:4']);
        $assessment = new Assessment();
        $assessment->setFindings([$finding]);
        $service = new UnusedReferenceService(new ProjectFiles(), new DiffWriter());

        $done = $service->execute($this->root, $assessment, $this->root . '/patches');

        self::assertCount(2, $done);
        foreach (glob($this->root . '/patches/*.patch') as $patch) {
            exec('cd ' . escapeshellarg($this->root) . ' && git apply -p1 ' . escapeshellarg($patch), $output, $code);
            self::assertSame(0, $code);
        }

        self::assertSame(['php' => '*'], json_decode(file_get_contents($this->root . '/composer.json'), true)['require']);
        self::assertStringNotContainsString('Reward', file_get_contents($this->root . '/module.xml'));
    }
}
