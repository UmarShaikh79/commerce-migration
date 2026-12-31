<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Structure;

use CommerceMigration\Company\Controller\AbstractAccountAction;
use CommerceMigration\Company\Service\TeamService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Renames a team.
 */
class EditTeam extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var TeamService */
    private TeamService $teams;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     * @param TeamService $teams
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger,
        TeamService $teams
    ) {
        parent::__construct($context, $customerSession, $logger);
        $this->teams = $teams;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $request = $this->getRequest();
            $this->teams->update(
                $this->customerId(),
                (int) $request->getParam('structure_id'),
                (string) $request->getParam('name'),
                (string) $request->getParam('description')
            );

            return (string) __('The team was saved.');
        }, 'company/structure/index');
    }
}
