<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Code\ComposerProposalService;
use PHPUnit\Framework\TestCase;

/**
 * A replaced Magento package stays only when the new store has it.
 */
final class ComposerReplaceTest extends TestCase
{
    private const TEMPLATE = __DIR__ . '/../../../../config/target/composer-2.4.9.json';

    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/replace-test-' . bin2hex(random_bytes(4));
        mkdir($this->project, 0700);
        $replace = ['magento/module-here' => '*', 'magento/module-gone' => '*', 'acme/theirs' => '*'];
        file_put_contents($this->project . '/composer.json', json_encode(['replace' => $replace]));
        file_put_contents($this->project . '/composer.lock', '{"packages": []}');
    }

    protected function tearDown(): void
    {
        unlink($this->project . '/composer.json');
        unlink($this->project . '/composer.lock');
        rmdir($this->project);
    }

    public function testAPackageTheNewStoreLacksIsNotReplaced(): void
    {
        $json = json_decode($this->propose(['magento/module-here'])->getJson(), true);

        self::assertSame(['magento/module-here', 'acme/theirs'], array_keys($json['replace']));
    }

    public function testWithoutANewStoreAllStayAndAreListed(): void
    {
        $proposal = $this->propose(null);

        self::assertCount(3, json_decode($proposal->getJson(), true)['replace']);
        self::assertCount(2, $proposal->getToResolve());
    }

    private function propose(?array $targetPackages): \CommerceMigration\Data\Code\ComposerProposal
    {
        $assessment = new Assessment();
        $assessment->setFindings([]);
        $assessment->setUncheckedPackages([]);
        $service = new ComposerProposalService(new ProjectFiles(), self::TEMPLATE);

        return $service->execute($this->project, $assessment, $targetPackages);
    }
}
