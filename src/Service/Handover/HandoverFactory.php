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

use CommerceMigration\Command\ApproveCommand;
use CommerceMigration\Command\DraftCommand;
use CommerceMigration\Command\QuestionsCommand;
use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use Symfony\Component\Console\Command\Command;

/**
 * Wires the hand-over commands.
 */
class HandoverFactory
{
    /**
     * @param ModelClientInterface $model
     * @return Command[]
     */
    public function createCommands(ModelClientInterface $model): array
    {
        $store = new HandoverStore(new HandoverMapper());
        $excerpts = new StatusExcerpts(new SecretRedactor(), new StatusDeclarations());
        $prompt = new StatusPrompt();
        $check = new DraftCheck(new StatusDeclarations());
        $drafts = new DraftService($model, $excerpts, $prompt, $check, $store);
        $followUp = new FollowUpService($model, $excerpts, $prompt, $check, $store);
        $writer = new CompanyStatusWriter(new CompanySettingsLoader());

        return [
            new QuestionsCommand($store),
            new DraftCommand($store, $drafts),
            new ApproveCommand($store, $writer, $followUp, new AnswerRenderer()),
        ];
    }
}
