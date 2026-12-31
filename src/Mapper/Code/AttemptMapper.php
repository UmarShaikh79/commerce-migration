<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Code;

use CommerceMigration\Data\Code\Attempt;

/**
 * Attempt to stored row and back.
 */
class AttemptMapper
{
    /**
     * @return array<string, string>
     */
    public function toRow(Attempt $attempt): array
    {
        return [
            'rule' => $attempt->getRule(),
            'stamp' => $attempt->getStamp(),
            'place' => $attempt->getPlace(),
            'file' => $attempt->getFile(),
            'outcome' => $attempt->getOutcome(),
            'code' => $attempt->getCode(),
            'problem' => $attempt->getProblem(),
            'source' => $attempt->getSource(),
            'result' => $attempt->getResult(),
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    public function fromRow(array $row): Attempt
    {
        return (new Attempt())
            ->setRule((string) ($row['rule'] ?? ''))
            ->setStamp((string) ($row['stamp'] ?? ''))
            ->setPlace((string) ($row['place'] ?? ''))
            ->setFile((string) ($row['file'] ?? ''))
            ->setOutcome((string) ($row['outcome'] ?? ''))
            ->setCode((string) ($row['code'] ?? ''))
            ->setProblem((string) ($row['problem'] ?? ''))
            ->setSource((string) ($row['source'] ?? ''))
            ->setResult((string) ($row['result'] ?? ''));
    }
}
