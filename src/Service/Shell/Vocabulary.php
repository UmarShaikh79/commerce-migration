<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Shell;

/**
 * Every word the window understands. Nothing outside this list exists.
 */
class Vocabulary
{
    public const WORDS = [
        'hints' => 'show this list',
        'status' => 'show the checklist, checked again just now',
        'next' => 'show what is suggested, and why',
        'show' => 'show what the next step will change',
        'log' => 'show the output of the last step',
        'questions' => 'see what is waiting for your decision',
        'check' => 'run the full check of a finished step',
        'back' => 'change an answer of the set-up',
        'quit' => 'leave; progress is saved',
    ];
}
