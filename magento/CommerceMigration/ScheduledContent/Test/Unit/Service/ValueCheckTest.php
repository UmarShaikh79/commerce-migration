<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Test\Unit\Service;

use CommerceMigration\ScheduledContent\Data\Field;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Service\ValueCheck;
use PHPUnit\Framework\TestCase;

class ValueCheckTest extends TestCase
{
    /**
     * What fits a field is let through.
     *
     * @return void
     */
    public function testFits(): void
    {
        $check = new ValueCheck();
        $check->assertFits(new Field('price', 'Price', 'number', [], true), '12.50', 0);
        $check->assertFits(new Field('name', 'Name', 'text', [], true), '', 2);
        $check->assertFits(new Field('note', 'Note'), '', 0);

        $this->addToAssertionCount(3);
    }

    /**
     * What does not fit is refused.
     *
     * @return void
     */
    public function testRefuses(): void
    {
        $status = new Field('status', 'Status', 'select', [['value' => '1', 'label' => 'On']]);
        $cases = [
            [new Field('price', 'Price', 'number'), 'cheap'],
            [new Field('from', 'From', 'date'), 'soon'],
            [$status, '7'],
            [new Field('name', 'Name', 'text', [], true), ''],
        ];
        foreach ($cases as [$field, $value]) {
            try {
                (new ValueCheck())->assertFits($field, $value, 0);
                self::fail($field->code . ' accepted ' . $value);
            } catch (ChangeException $exception) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
