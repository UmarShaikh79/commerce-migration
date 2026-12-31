<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Service\Safety\NetworkBlock;
use CommerceMigration\Service\Safety\ProjectConfiguration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Serves a test copy on this machine with nothing reaching outside: not the server, not the browser.
 */
class ServeCommand extends Command
{
    private ProjectConfiguration $configuration;

    private NetworkBlock $block;

    private string $router;

    private string $php;

    public function __construct(
        ProjectConfiguration $configuration,
        NetworkBlock $block,
        string $router,
        string $php
    ) {
        parent::__construct('serve');
        $this->configuration = $configuration;
        $this->block = $block;
        $this->router = $router;
        $this->php = $php;
    }

    /**
     * Declares the arguments and options.
     */
    protected function configure(): void
    {
        $this->setDescription('Open a test copy on this machine, cut off from the outside.');
        $this->addArgument('project', InputArgument::REQUIRED, 'The test project.');
        $this->addOption('port', null, InputOption::VALUE_REQUIRED, 'Port on this machine.', '8080');
    }

    /**
     * Runs until it is stopped with Ctrl-C.
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $project = rtrim((string) $input->getArgument('project'), '/');
        $port = (int) $input->getOption('port');
        $problem = $this->refusal($project, $port);
        if ($problem !== '') {
            $output->writeln('<error>' . $problem . '</error>');

            return Command::FAILURE;
        }

        $command = [$this->php, '-d', 'sendmail_path=/usr/bin/true', '-d', 'memory_limit=4G'];
        array_push($command, '-d', 'max_execution_time=600', '-S', '127.0.0.1:' . $port, '-t', 'pub/', $this->router);
        $output->writeln('Open http://localhost:' . $port . '/ (it must be the base URL of the copy). Ctrl-C stops.');
        $output->writeln('The browser is told to load nothing from other hosts.');
        $blocked = $this->block->problem($project);
        if ($blocked === '') {
            $command = $this->block->wrap($command);
            $output->writeln('The server cannot connect to other machines.');
        }

        if ($blocked !== '') {
            $output->writeln('<comment>The server is NOT blocked from other machines: ' . $blocked . '.</comment>');
        }

        $environment = ['PHP_CLI_SERVER_WORKERS' => '4'] + getenv();
        $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $project, $environment);
        if (!is_resource($process)) {
            return Command::FAILURE;
        }

        return proc_close($process);
    }

    private function refusal(string $project, int $port): string
    {
        if (!is_file($project . '/phpserver/router.php')) {
            return 'Not a Magento project: ' . $project;
        }

        if (!$this->configuration->isSecured($project)) {
            return 'Only a test copy that upgrade made safe can be served this way.';
        }

        if ($port < 1024) {
            return '--port needs a number from 1024 up.';
        }

        return '';
    }
}
