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
use CommerceMigration\Service\Code\ComposerProposalService;
use PHPUnit\Framework\TestCase;

/**
 * dependencies.cloud.keep_used: a Cloud package with an enabled module stays required.
 */
final class ComposerKeepsUsedCloudTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/composer-' . bin2hex(random_bytes(4));
        mkdir($this->root, 0700, true);
        $require = ['magento/magento-cloud-components' => '^1.0', 'magento/ece-tools' => '^2.0'];
        $replace = ['acme/unused' => '*', 'magento/ece-tools' => '*'];
        file_put_contents($this->root . '/composer.json', json_encode(['require' => $require, 'replace' => $replace]));
        file_put_contents($this->root . '/composer.lock', json_encode(['packages' => []]));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/*'));
        rmdir($this->root);
    }

    public function testTheUsedOneStays(): void
    {
        $assessment = new Assessment();
        $assessment->setFindings([
            $this->finding('dependencies.cloud.remove', 'magento/magento-cloud-components'),
            $this->finding('dependencies.cloud.remove', 'magento/ece-tools'),
            $this->finding('dependencies.cloud.keep_used', 'magento/magento-cloud-components'),
        ]);
        $assessment->setUncheckedPackages([]);
        $template = dirname(__DIR__, 4) . '/config/target/composer-2.4.9.json';

        $proposal = (new ComposerProposalService(new ProjectFiles(), $template))->execute($this->root, $assessment);
        $required = json_decode($proposal->getJson(), true)['require'];

        self::assertArrayHasKey('magento/magento-cloud-components', $required);
        self::assertArrayNotHasKey('magento/ece-tools', $required);
        self::assertSame(['acme/unused' => '*'], json_decode($proposal->getJson(), true)['replace']);
    }

    private function finding(string $rule, string $subject): AssessFinding
    {
        return (new AssessFinding())->setRuleId($rule)->setSubject($subject);
    }
}
