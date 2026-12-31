<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

// Stands in for bin/magento: loads the class against what 2.4.9 asks of it, then uses it.
abstract class Command
{
    abstract protected function execute(array $input): int;
}

require getcwd() . '/app/code/Acme/Eval/Subject.php';

$subject = new class extends Subject {
    public function run(array $input): int
    {
        return $this->execute($input);
    }
};
if ($subject->run(['a']) !== 0 || $subject->done !== ['A']) {
    echo 'The class no longer does its work.';
    exit(1);
}
