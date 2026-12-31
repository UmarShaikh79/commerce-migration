<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);
namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Service\Assess\Custom\CustomCodeAssessor;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Assess\RuleCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * A Commerce name the tool has no component for is listed as unknown.
 */
final class CustomCodeAssessorTest extends TestCase
{
    public function testEachNameGetsTheRuleForItsKind(): void
    {
        $root = sys_get_temp_dir() . '/assessor-' . bin2hex(random_bytes(4));
        $file = $root . '/app/code/Acme/Mixed/Model/Use.php';
        mkdir(dirname($file), 0700, true);
        file_put_contents($file, "<?php\nuse Magento_RewardStaging;\nuse Magento_Rma;\nuse Magento_Mystery;\n");
        $edition = new Edition();
        $edition->setCommerceModules(['RewardStaging', 'Rma', 'Mystery']);
        $catalogue = new RuleCatalogue(new AssessRuleMapper(), __DIR__ . '/../../../../rules');
        $assessor = new CustomCodeAssessor(new ProjectFiles(), new FindingFactory($catalogue));

        $found = [];
        foreach ($assessor->execute($root, $edition) as $finding) {
            $found[$finding->getRuleId()] = $finding->getDetail();
        }

        unlink($file);
        $expected = ['custom.staging' => 'RewardStaging', 'custom.module.disable' => 'Rma', 'custom.unknown' => 'Mystery'];
        self::assertSame($expected, $found);
    }

    public function testOwnMethodsAndRoutesAreListed(): void
    {
        $root = sys_get_temp_dir() . '/assessor-' . bin2hex(random_bytes(4));
        $etc = $root . '/app/code/Acme/Pay/etc';
        mkdir($etc, 0700, true);
        file_put_contents($etc . '/config.xml', '<config><default><payment><acme><model>A</model></acme></payment>'
            . '<carriers><bike><model>B</model></bike></carriers></default></config>');
        file_put_contents($etc . '/webapi.xml', '<routes><route url="/V1/acme" method="GET"/></routes>');
        $catalogue = new RuleCatalogue(new AssessRuleMapper(), __DIR__ . '/../../../../rules');
        $assessor = new CustomCodeAssessor(new ProjectFiles(), new FindingFactory($catalogue));

        $found = [];
        foreach ($assessor->execute($root, (new Edition())->setCommerceModules([])) as $finding) {
            $found[$finding->getRuleId()] = $finding->getDetail();
        }

        exec('rm -rf ' . escapeshellarg($root));
        ksort($found);
        $expected = ['integration.custom.port' => '/V1/acme', 'payment.custom.port' => 'acme',
            'shipping.custom.port' => 'bike'];
        self::assertSame($expected, $found);
    }
}
