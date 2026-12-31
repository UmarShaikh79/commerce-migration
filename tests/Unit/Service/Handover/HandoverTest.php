<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Tests\Unit\Service\Handover;

use CommerceMigration\Data\Handover\Note;
use CommerceMigration\Data\Handover\Question;
use CommerceMigration\Data\ModelReply;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Mapper\Handover\HandoverMapper;
use CommerceMigration\Service\Ai\ModelClientInterface;
use CommerceMigration\Service\Ai\SecretRedactor;
use CommerceMigration\Service\Handover\BlockerQuestions;
use CommerceMigration\Service\Handover\CompanyStatusWriter;
use CommerceMigration\Service\Handover\DraftCheck;
use CommerceMigration\Service\Handover\DraftService;
use CommerceMigration\Service\Handover\ExplanationLimits;
use CommerceMigration\Service\Handover\FollowUpService;
use CommerceMigration\Service\Handover\StatusDeclarations;
use CommerceMigration\Service\Handover\HandoverStore;
use CommerceMigration\Service\Handover\StatusExcerpts;
use CommerceMigration\Service\Handover\StatusPrompt;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HandoverTest extends TestCase
{
    private const FILE = 'app/code/Shop/Company/Model/Status.php';
    private const DECLARATION = 'const STATUS_ON_HOLD = 7;';
    private const LOGIN = 'app/code/Shop/Company/Model/Login.php';
    private const TEST = 'if ($company->getStatus() === 1) {';

    private string $dir;

    private string $status;

    private HandoverStore $store;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/handover' . bin2hex(random_bytes(4));
        mkdir($this->dir . '/' . dirname(self::FILE), 0700, true);
        file_put_contents(
            $this->dir . '/' . self::FILE,
            "<?php\nclass Status\n{\n    " . self::DECLARATION . "\n    const PASSWORD = 'open-sesame';\n}\n"
        );
        file_put_contents(
            $this->dir . '/' . self::LOGIN,
            "<?php\n// users may sign in\n" . self::TEST . "\n}\n"
        );
        $this->status = $this->dir . '/run/status.yaml';
        $this->store = new HandoverStore(new HandoverMapper());
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->dir));
    }

    public function testAStepReplacesWhatItWroteAndKeepsAnAnswer(): void
    {
        $this->store->replaceStep($this->status, 'upgrade', [$this->open('company.status.7'), $this->open('a.gone')]);
        $approved = $this->store->question($this->status, 'company.status.7');
        $this->store->update($this->status, $approved->setState(HandoverStore::APPROVED)->setBy('Ann'));
        $this->store->replaceStep($this->status, 'convert', [$this->open('convert.x')]);

        $note = (new Note())->setStep('upgrade')->setFound('A column nothing reads');
        $this->store->replaceStep($this->status, 'upgrade', [$this->open('company.status.7')], [$note]);

        $record = $this->store->read($this->status);
        $states = [];
        foreach ($record->getQuestions() as $question) {
            $states[$question->getId()] = $question->getState();
        }

        $this->assertSame(['convert.x' => 'open', 'company.status.7' => 'approved'], $states);
        $this->assertCount(1, $record->getNotes());
    }

    public function testABlockerBecomesAnOpenQuestion(): void
    {
        $questions = (new BlockerQuestions())->execute(['example_link: 2 rows point nowhere']);

        $this->assertStringStartsWith('convert.example_link.', $questions[0]->getId());
    }

    public function testTheExcerptsHoldTheDeclarationAndTheUsesWithSecretsMasked(): void
    {
        $excerpts = (new StatusExcerpts(new SecretRedactor(), new StatusDeclarations()))->execute($this->dir, 7);

        $this->assertSame(self::FILE, $excerpts[0]->getFile());
        $this->assertCount(2, $excerpts);
        $this->assertStringNotContainsString('open-sesame', implode("\n", $excerpts[0]->getLines()));
        $this->assertSame([], (new StatusExcerpts(new SecretRedactor(), new StatusDeclarations()))->execute($this->dir, 9));
    }

    public function testAStatusNamedByItsValueInAListIsFound(): void
    {
        $declarations = new StatusDeclarations();

        $this->assertTrue($declarations->declares('A/Source/Status.php', "['label' => 'X', 'value' => \"5\"],", 5));
        $this->assertFalse($declarations->declares('A/Source/Type.php', "['label' => 'X', 'value' => \"5\"],", 5));
        $this->assertSame(1, preg_match($declarations->usage([]), 'if ($accountStatus == 1) {'));
    }

    public function testAGoodReplyBecomesADraft(): void
    {
        $this->assertSame('', $this->draft($this->reply()));

        $draft = $this->store->readDraft($this->status, 'company.status.7');
        $this->assertFalse($draft->getAnswer()['can_order']);
        $this->assertSame('drafted', $this->store->question($this->status, 'company.status.7')->getState());
    }

    #[DataProvider('badReplies')]
    public function testABadReplyLeavesTheQuestionOpen(array $change, string $reason): void
    {
        $this->assertStringContainsString($reason, $this->draft(array_replace($this->reply(), $change)));
        $this->assertNull($this->store->readDraft($this->status, 'company.status.7'));
        $this->assertSame('open', $this->store->question($this->status, 'company.status.7')->getState());
    }

    public static function badReplies(): array
    {
        $wrongPlace = [['file' => self::FILE, 'line' => 2, 'text' => self::DECLARATION]];
        $nameOnly = [['file' => self::FILE, 'line' => 4, 'text' => self::DECLARATION]];
        $otherLine = [['file' => self::FILE, 'line' => 2, 'text' => 'class Status']];

        return [
            'an extra field' => [['note' => 'x'], 'expected fields'],
            'a flag as text' => [['can_login' => 'yes'], 'true or false'],
            'no quote' => [['quotes' => []], 'quotes no line'],
            'a line that is not there' => [['quotes' => $wrongPlace], 'not in the file'],
            'a line about something else' => [['quotes' => $otherLine], 'about this status'],
            'only the name, no test' => [['quotes' => $nameOnly], 'shows such a test'],
        ];
    }

    public function testAnApprovedStatusIsAddedAndTheRestOfTheFileStays(): void
    {
        $file = $this->dir . '/' . CompanySettingsLoader::FILE;
        mkdir(dirname($file));
        file_put_contents($file, "# ours\nstatuses:\n    4: {label: A, can_login: true, can_order: true}\n");
        $writer = new CompanyStatusWriter(new CompanySettingsLoader());
        $answer = ['label' => "Owner's hold", 'can_login' => true, 'can_order' => false];

        $writer->execute($this->dir, 7, $answer, 'Ann', '2026-01-01');

        $written = (string) file_get_contents($file);
        $this->assertStringContainsString('# ours', $written);
        $this->assertStringContainsString('approved by Ann on 2026-01-01', $written);
        $loaded = (new CompanySettingsLoader())->load($this->dir)->getStatuses();
        $this->assertSame("Owner's hold", $loaded[7]['label']);
        $this->expectException(UpgradeException::class);
        $writer->execute($this->dir, 7, $answer, 'Ann', '2026-01-01');
    }

    public function testAnExplanationIsKeptShortAndWhatIsCutIsMarked(): void
    {
        $long = implode(' ', array_fill(0, 25, 'word'));

        $kept = (new ExplanationLimits())->execute(['why' => array_fill(0, 8, $long), 'in_short' => ["a\x1B[31mb"]]);

        $this->assertCount(5, $kept['why']);
        $this->assertStringEndsWith('(cut)', $kept['why'][0]);
        $this->assertSame(['a [31mb'], $kept['in_short']);
    }

    public function testAFollowUpQuestionKeepsTheDraftAndReportsAFalseQuote(): void
    {
        $this->draft($this->reply());
        $before = file_get_contents($this->store->draftFile($this->status, 'company.status.7'));
        $reply = $this->reply();
        $reply['quotes'][1]['text'] = 'made up';
        $model = $this->createMock(ModelClientInterface::class);
        $model->method('complete')->willReturn((new ModelReply())->setContent((string) json_encode($reply)));
        $service = new FollowUpService(
            $model,
            new StatusExcerpts(new SecretRedactor(), new StatusDeclarations()),
            new StatusPrompt(),
            new DraftCheck(new StatusDeclarations()),
            $this->store
        );

        $draft = $this->store->readDraft($this->status, 'company.status.7');
        $answer = $service->execute($this->status, $draft, 'Why?');

        $this->assertSame(1, $answer['unproven']);
        $this->assertSame($before, file_get_contents($this->store->draftFile($this->status, 'company.status.7')));
    }

    private function open(string $id): Question
    {
        return (new Question())->setId($id)->setFound('Something')->setAnswerGoesTo('a file');
    }

    private function reply(): array
    {
        return [
            'label' => 'On hold',
            'can_login' => true,
            'can_order' => false,
            'in_short' => ['Users can log in.'],
            'why' => ['Line one.'],
            'not_sure' => ['Nothing'],
            'quotes' => [
                ['file' => self::FILE, 'line' => 4, 'text' => self::DECLARATION],
                ['file' => self::LOGIN, 'line' => 3, 'text' => self::TEST],
            ],
        ];
    }

    private function draft(array $content): string
    {
        $reply = (new ModelReply())->setContent((string) json_encode($content));
        $model = $this->createMock(ModelClientInterface::class);
        $model->method('complete')->willReturn($reply);
        $service = new DraftService(
            $model,
            new StatusExcerpts(new SecretRedactor(), new StatusDeclarations()),
            new StatusPrompt(),
            new DraftCheck(new StatusDeclarations()),
            $this->store
        );
        $this->store->replaceStep($this->status, 'upgrade', [$this->open('company.status.7')]);
        $question = $this->store->question($this->status, 'company.status.7');

        return $service->execute($this->status, $question, $this->dir, 'a-model');
    }
}
