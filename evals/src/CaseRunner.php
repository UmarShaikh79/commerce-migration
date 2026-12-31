<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Code\CodeFactory;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Runs "code --patches" on a copy of one case and judges what came out by running it.
 */
final class CaseRunner
{
    private string $toolDir;

    public function __construct(string $toolDir)
    {
        $this->toolDir = $toolDir;
    }

    public function execute(
        EvalCase $case,
        ModelClientInterface $client,
        string $model,
        string $memoryDir = ''
    ): Verdict {
        $work = sys_get_temp_dir() . '/eval-' . bin2hex(random_bytes(4));
        $project = $work . '/project';
        $run = $work . '/run';
        $this->copy($this->toolDir . '/evals/base', $project);
        $this->copy($case->getFolder() . '/project', $project);

        $command = (new CodeFactory())->createCommand($this->toolDir, $client);
        $tester = new CommandTester($command);
        // Without a folder for it nothing is remembered, so that two runs can be compared.
        $memory = $memoryDir === ''
            ? ['--no-memory' => true]
            : ['--memory' => $memoryDir . '/' . $case->getName() . '.jsonl'];
        $status = $tester->execute($memory + [
            'project' => $project,
            '--patches' => true,
            '--model' => $model,
            '--output' => $run,
        ]);
        $verdict = $status === 0
            ? $this->judge($case, $project, $run)
            : new Verdict(Verdict::ERROR, trim($tester->getDisplay()));
        // A wrong proposal is the thing to look at, so it is kept with the results.
        if ($verdict->getOutcome() === Verdict::WRONG_ACCEPTED && $model !== 'scripted') {
            $this->copy($run, $this->toolDir . '/evals/results/wrong/' . $case->getName());
        }

        $this->remove($work);

        return $verdict;
    }

    private function judge(EvalCase $case, string $project, string $run): Verdict
    {
        $report = (string) file_get_contents($run . '/code-report.md');
        if (str_contains($report, 'did not answer')) {
            return new Verdict(Verdict::ERROR, 'The model did not answer.');
        }

        $patches = glob($run . '/patches/*.patch') ?: [];
        $proposed = $patches !== [] || is_dir($run . '/theme-proposals');
        if (!$proposed) {
            $outcome = $case->expectsProposal() ? Verdict::MISSED : Verdict::LEFT_CORRECTLY;

            return new Verdict($outcome, $this->reason($report));
        }

        if (!$case->expectsProposal()) {
            return new Verdict(Verdict::WRONG_ACCEPTED, 'A proposal was made where a person had to decide.');
        }

        foreach ($patches as $patch) {
            $this->shell(['patch', '-s', '-p1', '-d', $project, '-i', $patch]);
        }

        [$code, $output] = $this->shell([PHP_BINARY, $case->getFolder() . '/check.php', $project, $run]);
        if ($code !== 0) {
            return new Verdict(Verdict::WRONG_ACCEPTED, $output);
        }

        return new Verdict(Verdict::PASSED);
    }

    /**
     * @return string The first line of the report that says why something was left.
     */
    private function reason(string $report): string
    {
        foreach (explode("\n", $report) as $line) {
            if (preg_match('#(for_a_person|by hand) .+#', $line, $match) === 1) {
                return $match[0];
            }
        }

        return 'No reason in the report.';
    }

    /**
     * @param string[] $command
     * @return array{int, string} Exit code and everything printed.
     */
    private function shell(array $command): array
    {
        $line = implode(' ', array_map('escapeshellarg', $command)) . ' 2>&1';
        $output = [];
        $code = 0;
        exec($line, $output, $code);

        return [$code, trim(implode("\n", $output))];
    }

    private function copy(string $from, string $to): void
    {
        if (!is_dir($from)) {
            throw new RuntimeException('Missing folder: ' . $from);
        }

        is_dir($to) || mkdir($to, 0700, true);
        foreach (new FilesystemIterator($from) as $item) {
            $target = $to . '/' . $item->getFilename();
            if ($item->isDir()) {
                $this->copy($item->getPathname(), $target);
                continue;
            }

            copy($item->getPathname(), $target);
        }
    }

    private function remove(string $folder): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($folder);
    }
}
