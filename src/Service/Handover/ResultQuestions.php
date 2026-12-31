<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Data\Verify\CheckResult;

/**
 * A failed check as one open question. Only the number of failures is recorded; the report names them.
 */
class ResultQuestions
{
    /**
     * @param string $step
     * @param CheckResult[] $results
     * @param string $answer Where the answer goes.
     * @return Question[]
     */
    public function execute(string $step, array $results, string $answer): array
    {
        $questions = [];
        foreach ($results as $result) {
            if ($result->getFailures() === []) {
                continue;
            }

            $questions[] = (new Question())
                ->setId($step . '.' . preg_replace('/[^A-Za-z0-9_]+/', '_', strtolower((string) $result->getName())))
                ->setFound((string) $result->getName() . ' does not pass; see the report of the step')
                ->setFacts(['failures' => count($result->getFailures())])
                ->setAnswerGoesTo($answer);
        }

        return $questions;
    }
}
