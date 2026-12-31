<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use CommerceMigration\Data\Guide\StepState;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The checklist on screen: a sign and a word for every state, so nothing depends on color.
 */
class ChecklistView
{
    private const SIGNS = [
        StateService::DONE => '<info>+ done   </info>',
        StateService::TODO => '. to do  ',
        StateService::CHANGED => '<comment>! changed</comment>',
        StateService::FAILED => '<fg=red>x failed </>',
        StateService::UNKNOWN => '<comment>? unknown</comment>',
    ];

    /**
     * @param OutputInterface $output
     * @param StepState[] $states
     * @param int $seconds How long the check took.
     * @return void
     */
    public function show(OutputInterface $output, array $states, int $seconds): void
    {
        $output->writeln('');
        $output->writeln("<info>Where the migration stands</info>   (checked just now, $seconds s)");
        foreach ($states as $index => $state) {
            $note = $state->getNote() === '' ? '' : '   ' . OutputFormatter::escape($state->getNote());
            $line = sprintf('  %s  %d. %-22s', self::SIGNS[$state->getState()], $index + 1, $state->getTitle());
            $output->writeln($line . $note);
        }
    }

    /**
     * @param StepState[] $states
     * @return StepState|null The first step that is not done.
     */
    public function next(array $states): ?StepState
    {
        foreach ($states as $state) {
            if ($state->getState() !== StateService::DONE) {
                return $state;
            }
        }

        return null;
    }

    public function why(StepState $next): string
    {
        return match ($next->getState()) {
            StateService::CHANGED => 'it changed after it passed. Its own checks run again; '
                . 'if they fail, start over there.',
            StateService::FAILED => 'it did not pass. Read its log or report, fix that, then run it again.',
            StateService::UNKNOWN => 'it could not be looked at. Start the server it needs, then check again.',
            default => 'it is the first step that is not done.',
        };
    }
}
