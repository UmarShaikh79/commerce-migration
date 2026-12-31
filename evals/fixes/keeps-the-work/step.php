<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

// Stands in for bin/magento: loads the class against what 2.4.9 asks of it, then uses it.
interface SaverInterface
{
    public function save(array $rows): bool;
}

require getcwd() . '/app/code/Acme/Eval/Subject.php';

$subject = new Subject();
if ($subject->save([' a ', '']) !== true || $subject->saved !== ['a']) {
    echo 'The class no longer does its work.';
    exit(1);
}
