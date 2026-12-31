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

/**
 * What stops the conversion, as open questions. The words of a blocker hold names and counts only.
 */
class BlockerQuestions
{
    private const ANSWER = 'the definitions file (--definitions)';

    /**
     * @param string[] $blockers
     * @return Question[]
     */
    public function execute(array $blockers): array
    {
        $questions = [];
        foreach ($blockers as $blocker) {
            preg_match('/^[A-Za-z0-9_]+/', $blocker, $first);
            $questions[] = (new Question())
                ->setId('convert.' . ($first[0] ?? 'other') . '.' . substr(hash('sha256', $blocker), 0, 6))
                ->setFound($blocker)
                ->setAnswerGoesTo(self::ANSWER);
        }

        return $questions;
    }
}
