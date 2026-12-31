<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\BuildException;
use CommerceMigration\Service\Build\BuildProjectService;
use CommerceMigration\Service\Build\BuildReportWriter;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Builds the new project from the old one (page 40).
 */
class BuildCommand extends Command
{
    public function __construct(
        private readonly BuildProjectService $build,
        private readonly BuildReportWriter $reportWriter,
        private readonly string $toolDir
    ) {
        parent::__construct('build');
    }

    protected function configure(): void
    {
        $this->setDescription('Copy the old project\'s code and themes into a new Open Source project, and fix what stops it.');
        $this->addArgument('old', InputArgument::REQUIRED, 'The Commerce project. It is only read.');
        $this->addArgument('new', InputArgument::REQUIRED, 'An installed Magento Open Source project. It is changed.');
        $this->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Folder for the report.');
        $this->addOption('no-compile', null, InputOption::VALUE_NONE, 'Stop before setup:di:compile.');
        $this->addOption('model', null, InputOption::VALUE_REQUIRED, 'Local model that fixes errors.', 'gpt-oss:20b');
        $this->addOption('no-model', null, InputOption::VALUE_NONE, 'Fix only what a built-in rule can.');
        $this->addOption('stop-on-error', null, InputOption::VALUE_NONE, 'Stop rather than switch a module off.');
        $this->addOption('max-fixes', null, InputOption::VALUE_REQUIRED, 'Errors the model may fix in one run; rules are not counted.', '25');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $old = rtrim((string) $input->getArgument('old'), '/');
        $new = rtrim((string) $input->getArgument('new'), '/');
        $folder = (string) ($input->getOption('output') ?? $this->toolDir . '/work/build-' . basename($new));
        try {
            $result = $this->build->execute(
                $old,
                $new,
                $folder,
                !$input->getOption('no-compile'),
                $input->getOption('no-model') ? '' : (string) $input->getOption('model'),
                (int) $input->getOption('max-fixes'),
                static fn (string $line) => $output->writeln($line),
                !$input->getOption('stop-on-error')
            );
        } catch (BuildException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln($this->reportWriter->verdict($result));
        $output->writeln('Report: ' . $this->reportWriter->execute($result, $folder));

        if ($result->getStoppedAt() !== '' || $result->getSwitchedOff() !== []) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
