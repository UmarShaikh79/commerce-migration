<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Model\ResourceModel\Team;
use CommerceMigration\Company\Service\SubtreeService;
use CommerceMigration\Company\Service\TeamService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The team and structure mutations.
 */
class TeamChange implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /** @var TeamService */
    private TeamService $teams;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var Team */
    private Team $rows;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     * @param TeamService $teams
     * @param SubtreeService $subtree
     * @param Team $rows
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data,
        TeamService $teams,
        SubtreeService $subtree,
        Team $rows
    ) {
        $this->company = $company;
        $this->data = $data;
        $this->teams = $teams;
        $this->subtree = $subtree;
        $this->rows = $rows;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->company->customerId($context);
        $input = (array) ($args['input'] ?? []);
        try {
            switch ($field->getName()) {
                case 'createCompanyTeam':
                    $teamId = $this->teams->create(
                        $customerId,
                        $this->company->decode($input['target_id'] ?? null),
                        (string) $input['name'],
                        (string) ($input['description'] ?? '')
                    );

                    return ['team' => $this->data->team((array) $this->rows->find($teamId))];
                case 'updateCompanyTeam':
                    $teamId = $this->company->decode((string) $input['id']);
                    $stored = (array) $this->rows->find($teamId);
                    $this->teams->update(
                        $customerId,
                        $this->place($customerId, $teamId),
                        (string) ($input['name'] ?? $stored['name'] ?? ''),
                        (string) ($input['description'] ?? $stored['description'] ?? '')
                    );

                    return ['team' => $this->data->team((array) $this->rows->find($teamId))];
                case 'deleteCompanyTeam':
                    $this->teams->delete(
                        $customerId,
                        $this->place($customerId, $this->company->decode((string) $args['id']))
                    );

                    return ['success' => true];
                default:
                    $this->teams->move(
                        $customerId,
                        $this->company->decode((string) $input['tree_id']),
                        $this->company->decode((string) $input['parent_tree_id'])
                    );

                    return ['company' => $this->data->company($this->company->companyId($customerId))];
            }
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()));
        }
    }

    /**
     * Place the team change.
     *
     * @param int $customerId
     * @param int $teamId
     * @return int The team's place in the part of the tree the customer may change.
     */
    private function place(int $customerId, int $teamId): int
    {
        foreach ($this->subtree->nodes($customerId) as $node) {
            if ((int) $node['entity_type'] !== 1) {
                continue;
            }

            if ((int) $node['entity_id'] !== $teamId) {
                continue;
            }

            return (int) $node['structure_id'];
        }

        throw new GraphQlInputException(__('The team does not exist.'));
    }
}
