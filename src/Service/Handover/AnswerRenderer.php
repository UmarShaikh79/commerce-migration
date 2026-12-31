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

use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Draws every answer of the model the same way. The model gives sentences; the layout is made here.
 */
class AnswerRenderer
{
    private const TITLES = ['in_short' => 'In short', 'why' => 'Why', 'not_sure' => 'Not sure about'];

    public function explanation(OutputInterface $output, array $explanation): void
    {
        foreach (self::TITLES as $heading => $title) {
            $sentences = (array) ($explanation[$heading] ?? []);
            if ($sentences === [] && $heading === 'not_sure') {
                $sentences = ['The model did not say.'];
            }

            $this->section($output, $title, $sentences);
        }
    }

    public function proof(OutputInterface $output, array $quotes, int $unproven = 0): void
    {
        $lines = array_map(
            static fn (array $quote): string => $quote['file'] . ':' . $quote['line'] . '  ' . trim($quote['text']),
            $quotes
        );
        if ($unproven > 0) {
            $lines[] = "No proof found for $unproven quoted line(s).";
        }

        $this->section($output, 'Proof (lines copied from your code)', $lines === [] ? ['No proof found.'] : $lines);
    }

    /**
     * @param OutputInterface $output
     * @param string $title
     * @param string[] $lines
     * @return void
     */
    public function section(OutputInterface $output, string $title, array $lines): void
    {
        if ($lines === []) {
            return;
        }

        $output->writeln('');
        $output->writeln("<comment>$title</comment>");
        foreach ($lines as $line) {
            $output->writeln('  - ' . OutputFormatter::escape((string) $line));
        }
    }
}
