<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Validator;

use CommerceMigration\Validator\TemplateValidator;
use PHPUnit\Framework\TestCase;

/**
 * Words and markup may change; nothing new may run.
 */
final class TemplateValidatorTest extends TestCase
{
    private const OURS = '<p class="a"><?= $escaper->escapeHtml(__(\'Points\')) ?></p>';

    public function testNewClassesAndWordsPass(): void
    {
        $new = '<div class="theme"><?= $escaper->escapeHtml(__(\'My points\')) ?></div>';

        self::assertSame([], (new TemplateValidator())->validate(self::OURS, $new, 'Reward'));
    }

    public function testACallFromTheThemeIsRefused(): void
    {
        $new = '<?= $block->getMaxBalance() ?>';

        self::assertSame(['Adds a call: getmaxbalance'], (new TemplateValidator())->validate(self::OURS, $new, 'Reward'));
    }

    public function testAScriptAndACommerceNameAreRefused(): void
    {
        $new = self::OURS . '<script data-x="Magento_Reward/js/a"></script>';

        self::assertCount(2, (new TemplateValidator())->validate(self::OURS, $new, 'Reward'));
    }
}
