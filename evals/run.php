<?php
/**
 * php evals/run.php [--self-test] [--model=name] [--memory=folder] [case name start ...]
 *
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

use CommerceMigration\Evals\CaseLoader;
use CommerceMigration\Evals\CaseRunner;
use CommerceMigration\Evals\EvalCase;
use CommerceMigration\Evals\ScriptedClient;
use CommerceMigration\Evals\Verdict;
use CommerceMigration\Service\Ai\LocalEndpointGuard;
use CommerceMigration\Service\Ai\OllamaClient;

$toolDir = dirname(__DIR__);
require $toolDir . '/vendor/autoload.php';
foreach (glob(__DIR__ . '/src/*.php') as $file) {
    require $file;
}

$arguments = array_slice($_SERVER['argv'], 1);
$selfTest = in_array('--self-test', $arguments, true);
$model = 'gpt-oss:20b';
$memoryDir = '';
$filters = [];
foreach ($arguments as $argument) {
    if (str_starts_with($argument, '--model=')) {
        $model = substr($argument, strlen('--model='));
        continue;
    }

    if (str_starts_with($argument, '--memory=')) {
        $memoryDir = substr($argument, strlen('--memory='));
        continue;
    }

    if (!str_starts_with($argument, '--')) {
        $filters[] = $argument;
    }
}

$cases = (new CaseLoader())->load(__DIR__ . '/cases', $filters);
$runner = new CaseRunner($toolDir);

// The checks are proven first: a right answer must pass and a wrong one must never count as passed.
if ($selfTest) {
    $broken = 0;
    foreach ($cases as $case) {
        foreach (['good', 'bad'] as $kind) {
            $answer = $case->getAnswer($kind);
            if ($answer === null) {
                continue;
            }

            $verdict = $runner->execute($case, new ScriptedClient($answer), 'scripted');
            $right = $case->expectsProposal() ? Verdict::PASSED : Verdict::LEFT_CORRECTLY;
            // A wrong answer may be caught by the tool or by the case, but must never count as a pass.
            $ok = $kind === 'good'
                ? $verdict->getOutcome() === $right
                : $verdict->getOutcome() !== Verdict::PASSED;
            $broken += $ok ? 0 : 1;
            printf("%-4s %-22s %-5s %s %s\n", $ok ? 'ok' : 'FAIL', $case->getName(), $kind,
                $verdict->getOutcome(), str_replace("\n", ' ', $verdict->getNote()));
        }
    }

    exit($broken === 0 ? 0 : 1);
}

$client = new OllamaClient(new LocalEndpointGuard());
$totals = [];
$results = [];
foreach ($cases as $case) {
    $started = microtime(true);
    $verdict = $runner->execute($case, $client, $model, $memoryDir);
    $seconds = (int) round(microtime(true) - $started);
    $totals[$verdict->getOutcome()] = ($totals[$verdict->getOutcome()] ?? 0) + 1;
    $results[$case->getName()] = [
        'outcome' => $verdict->getOutcome(),
        'seconds' => $seconds,
        'note' => $verdict->getNote(),
    ];
    printf("%-22s %-15s %4ds %s\n", $case->getName(), $verdict->getOutcome(), $seconds,
        str_replace("\n", ' ', $verdict->getNote()));
}

is_dir(__DIR__ . '/results') || mkdir(__DIR__ . '/results', 0700, true);
$summary = ['model' => $model, 'memory' => $memoryDir !== '', 'date' => date('c'), 'totals' => $totals, 'cases' => $results];
file_put_contents(__DIR__ . '/results/' . date('Ymd-His') . '.json', json_encode($summary, JSON_PRETTY_PRINT) . "\n");
echo json_encode($totals), "\n";
