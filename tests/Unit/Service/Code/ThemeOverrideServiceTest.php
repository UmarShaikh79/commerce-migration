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
use CommerceMigration\Data\ModelReply;
use CommerceMigration\Data\Rule;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Code\ThemeOverrideService;
use CommerceMigration\Validator\TemplateValidator;
use PHPUnit\Framework\TestCase;

/**
 * An unchanged copy is dropped, a changed one gets a proposal, an unlisted one goes to a person.
 */
final class ThemeOverrideServiceTest extends TestCase
{
    private const THEME = 'app/design/frontend/Acme/base/Magento_Reward/templates/';

    public function testEachOverrideGetsItsAnswer(): void
    {
        $root = sys_get_temp_dir() . '/theme-' . bin2hex(random_bytes(4));
        $original = $root . '/vendor/magento/module-reward/view/frontend/templates/tooltip.phtml';
        $this->put($original, "<p>Same</p>\n");
        $this->put($root . '/' . self::THEME . 'tooltip.phtml', "<p>Same</p>\n");
        $this->put($root . '/' . self::THEME . 'customer/reward.phtml', "<div class=\"mine\">Points</div>\n");
        $this->put($root . '/' . self::THEME . 'customer/reward/info.phtml', "<p>Mine</p>\n");
        $reply = (new ModelReply())->setContent((string) json_encode(['cannot_do' => false, 'template' => '<p>x</p>']));
        $model = $this->createStub(ModelClientInterface::class);
        $model->method('complete')->willReturn($reply);
        $finding = (new AssessFinding())->setRuleId('custom.theme.override')->setLocations([
            self::THEME . 'tooltip.phtml',
            self::THEME . 'customer/reward.phtml',
            self::THEME . 'customer/reward/info.phtml',
        ]);
        $assessment = new Assessment();
        $assessment->setFindings([$finding]);
        $toolDir = dirname(__DIR__, 4);
        $service = new ThemeOverrideService(
            new ProjectFiles(),
            $model,
            new TemplateValidator(),
            new SecretRedactor(),
            $toolDir
        );

        $done = $service->execute($root, $assessment, new Rule(), 'local', $root . '/run');

        self::assertStringStartsWith('drop ', $done[0]);
        self::assertStringStartsWith('proposed theme-proposals/', $done[1]);
        self::assertStringContainsString('no template of ours', $done[2]);
        self::assertFileExists($root . '/run/theme-proposals/app/design/frontend/Acme/base/'
            . 'CommerceMigration_RewardPoints/templates/account/balance.phtml');
        exec('rm -rf ' . escapeshellarg($root));
    }

    private function put(string $path, string $content): void
    {
        is_dir(dirname($path)) || mkdir(dirname($path), 0700, true);
        file_put_contents($path, $content);
    }
}
