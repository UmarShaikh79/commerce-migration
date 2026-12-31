<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper;

use CommerceMigration\Data\Proposal;
use CommerceMigration\Exception\BoundaryException;

/**
 * Turns the model's JSON into a Proposal. Anything outside the contract is rejected.
 */
class ProposalMapper
{
    public const STATUS_PATCH = 'patch';
    public const STATUS_CANNOT_DO = 'cannot_do';

    private const KEYS = ['status', 'reason', 'new_code'];

    public function map(string $json): Proposal
    {
        $unfenced = preg_replace('/^```(?:json)?\s*(.*?)\s*```$/s', '$1', trim($json));
        $row = json_decode((string) $unfenced, true);
        if (!is_array($row)) {
            throw new BoundaryException('The model did not return a JSON object.');
        }

        $keys = array_keys($row);
        if (array_diff($keys, self::KEYS) !== []) {
            throw new BoundaryException('The model returned unexpected fields.');
        }

        if (array_diff(self::KEYS, $keys) !== []) {
            throw new BoundaryException('The model left out required fields.');
        }

        if (array_filter($row, 'is_string') !== $row) {
            throw new BoundaryException('Every field must be a string.');
        }

        if (!in_array($row['status'], [self::STATUS_PATCH, self::STATUS_CANNOT_DO], true)) {
            throw new BoundaryException('Unknown status.');
        }

        $proposal = new Proposal();
        $proposal->setStatus($row['status']);
        $proposal->setReason($row['reason']);
        $proposal->setNewCode($row['new_code']);

        return $proposal;
    }

    /**
     * JSON schema the runtime uses to constrain the model.
     *
     * @return array<string, mixed>
     */
    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'status' => ['type' => 'string', 'enum' => [self::STATUS_PATCH, self::STATUS_CANNOT_DO]],
                'reason' => ['type' => 'string'],
                'new_code' => ['type' => 'string'],
            ],
            'required' => self::KEYS,
            'additionalProperties' => false,
        ];
    }
}
