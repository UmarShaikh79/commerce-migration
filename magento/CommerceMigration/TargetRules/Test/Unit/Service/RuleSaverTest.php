<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Test\Unit\Service;

use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use CommerceMigration\TargetRules\Model\RuleFactory;
use CommerceMigration\TargetRules\Service\RuleSaver;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\Filter\Date;
use PHPUnit\Framework\TestCase;

/**
 * What the rule form refuses.
 */
class RuleSaverTest extends TestCase
{
    /**
     * @return void
     */
    public function testRefusesBadForms(): void
    {
        $rules = $this->createMock(RuleResource::class);
        $rules->expects(self::never())->method('save');
        $saver = new RuleSaver($this->createMock(RuleFactory::class), $rules, $this->createMock(Date::class));
        $condition = ['type' => 'Magento\\TargetRule\\Model\\Actions\\Condition\\Product\\Attributes'];
        $forms = [
            ['name' => ' ', 'apply_to' => 1],
            ['name' => 'x', 'apply_to' => 9],
            ['name' => 'x', 'apply_to' => 1, 'rule' => ['actions' => ['1--1' => ['type' => 'DateTime']]]],
            ['name' => 'x', 'apply_to' => 1, 'rule' => ['actions' => ['1--1' => $condition + ['attribute' => 'a`b']]]],
        ];
        $refused = 0;
        foreach ($forms as $form) {
            try {
                $saver->save(0, $form);
            } catch (LocalizedException $exception) {
                $refused++;
            }
        }

        self::assertSame(count($forms), $refused);
    }
}
