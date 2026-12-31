<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\QuitException;
use CommerceMigration\Service\Shell\Conversation;
use CommerceMigration\Service\Shell\Migration;
use CommerceMigration\Service\Shell\SetupService;
use CommerceMigration\Service\Shell\Understander;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * The conversation window: welcomes, sets a migration up, then runs it step by step.
 */
class ShellCommand extends Command
{
    private SetupService $setup;

    private Migration $migration;

    private Understander $understander;

    public function __construct(SetupService $setup, Migration $migration, Understander $understander)
    {
        parent::__construct('shell');
        $this->setup = $setup;
        $this->migration = $migration;
        $this->understander = $understander;
    }

    protected function configure(): void
    {
        $this->setDescription('Talk through a migration in one window. Also what `migrate` alone does.');
        $this->addArgument('folder', InputArgument::OPTIONAL, 'The working folder of a migration to continue.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Large stores need more than PHP gives a script by default.
        ini_set('memory_limit', '4G');
        $talk = new Conversation($input, $output, $this->understander);
        $talk->say('');
        $talk->say('  <info>Commerce Migration</info>');
        $talk->say('  I move an Adobe Commerce store to Magento Open Source, one step at a time.');
        $talk->say('  Nothing changes without your yes. Type "hints" at any time.');
        $talk->say('');
        $folder = '';
        try {
            $folder = $this->setup->folder($talk, (string) $input->getArgument('folder'));
            $settings = $this->setup->execute($talk, $folder);
            $this->migration->execute($this->getApplication(), $talk, $folder, $settings);
        } catch (QuitException $exception) {
            $talk->say('');
            $talk->say('Stopped. Your progress is saved.');
            if ($folder !== '') {
                $talk->tell("To continue: migrate $folder");
            }
        }

        return Command::SUCCESS;
    }
}
