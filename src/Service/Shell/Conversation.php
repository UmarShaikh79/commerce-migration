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

use CommerceMigration\Exception\QuitException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

/**
 * Asks and listens. An unclear answer is asked about; it is never taken for a yes.
 */
class Conversation
{
    private InputInterface $input;

    private OutputInterface $output;

    private Understander $understander;

    public function __construct(InputInterface $input, OutputInterface $output, Understander $understander)
    {
        $this->input = $input;
        $this->output = $output;
        $this->understander = $understander;
    }

    public function say(string $text = ''): void
    {
        $this->output->writeln($text);
    }

    public function tell(string $text): void
    {
        $this->output->writeln(OutputFormatter::escape($text));
    }

    public function getOutput(): OutputInterface
    {
        return $this->output;
    }

    public function getInput(): InputInterface
    {
        return $this->input;
    }

    /**
     * @param string $question
     * @param array<string, string> $answers What answers this question: word => what it does.
     * @return string One of the answers, or a word of the vocabulary.
     * @throws QuitException
     */
    public function choose(string $question, array $answers): string
    {
        $choices = $answers + Vocabulary::WORDS;
        $this->say($question);
        while (true) {
            $typed = $this->read();
            if ($typed === '') {
                $this->say('I am waiting for your answer. ' . $question);
                continue;
            }

            if (str_contains($typed, ' ')) {
                $this->say('Let me work out what you mean. This can take a minute...');
            }

            $meant = $this->understander->execute($typed, $choices);
            $word = $meant['kind'] === Understander::EXACT ? $meant['choices'][0] : '';
            if ($meant['kind'] === Understander::SUGGEST) {
                $word = $this->confirm($meant['choices'], $choices);
            }

            if ($meant['kind'] === Understander::NONE) {
                $this->say('I can only help with this migration. Here is what you can type:');
                $this->hints($answers);
                continue;
            }

            if ($word === 'hints') {
                $this->hints($answers);
                $this->say($question);
                continue;
            }

            if ($word === 'quit') {
                throw new QuitException();
            }

            if ($word !== '') {
                return $word;
            }

            $this->say($question);
        }
    }

    /**
     * A free answer, such as a folder. "hints" and "quit" still work.
     */
    public function text(string $question): string
    {
        $this->say($question);
        while (true) {
            $typed = $this->read();
            if ($typed === '') {
                $this->say('I am waiting for your answer. ' . $question);
                continue;
            }

            if (strtolower($typed) === 'quit') {
                throw new QuitException();
            }

            if (strtolower($typed) === 'hints') {
                $this->hints([]);
                $this->say($question);
                continue;
            }

            return $typed;
        }
    }

    public function secret(string $question): string
    {
        $prompt = (new Question($question . ' '))->setHidden(true)->setHiddenFallback(true);

        return $this->ask($prompt);
    }

    public function hints(array $answers): void
    {
        foreach ($answers + Vocabulary::WORDS as $word => $does) {
            $this->tell(sprintf('  %-10s %s', $word, $does));
        }
    }

    /**
     * @return string The word picked from the suggestions; nothing when none was.
     */
    private function confirm(array $suggested, array $choices): string
    {
        if (count($suggested) === 1) {
            $word = $suggested[0];
            $this->tell("Did you mean \"$word\" ({$choices[$word]})? (yes/no)");
            $picked = strtolower($this->read()) === 'yes' ? $word : '';

            return $this->sure($picked);
        }

        $this->say('Did you mean:');
        foreach ($suggested as $index => $word) {
            $this->tell(sprintf('  %d. %-8s %s', $index + 1, $word, $choices[$word]));
        }

        $this->say('Type the number, or say it another way.');
        $number = $this->read();

        return $this->sure(ctype_digit($number) ? (string) ($suggested[(int) $number - 1] ?? '') : '');
    }

    /**
     * A picked suggestion is not a yes: what changes something is typed.
     */
    private function sure(string $word): string
    {
        if ($word === 'yes') {
            $this->say('To go ahead, type yes.');

            return '';
        }

        return $word;
    }

    private function read(): string
    {
        return $this->ask(new Question('<info>></info> '));
    }

    private function ask(Question $question): string
    {
        try {
            return trim((string) (new QuestionHelper())->ask($this->input, $this->output, $question));
        } catch (MissingInputException $exception) {
            throw new QuitException();
        }
    }
}
