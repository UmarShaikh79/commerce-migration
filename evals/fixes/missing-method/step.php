<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

// Stands in for bin/magento: loads the class against what 2.4.9 asks of it, then uses it.
interface TwoInterface
{
    public function first(): int;

    public function second(): int;
}

require getcwd() . '/app/code/Acme/Eval/Subject.php';


