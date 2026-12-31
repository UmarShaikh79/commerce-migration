<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Account;

use CommerceMigration\Company\Service\RegistrationService;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Takes a registration request.
 */
class CreatePost implements HttpPostActionInterface
{
    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /** @var RegistrationService */
    private RegistrationService $registrations;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param ResultFactory $results
     * @param RequestInterface $request
     * @param ManagerInterface $messages
     * @param RegistrationService $registrations
     * @param LoggerInterface $logger
     */
    public function __construct(
        ResultFactory $results,
        RequestInterface $request,
        ManagerInterface $messages,
        RegistrationService $registrations,
        LoggerInterface $logger
    ) {
        $this->results = $results;
        $this->request = $request;
        $this->messages = $messages;
        $this->registrations = $registrations;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->results->create(ResultFactory::TYPE_REDIRECT);
        try {
            $this->registrations->register((array) $this->request->getParams());
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());

            return $redirect->setPath('company/account/create');
        } catch (\Exception $exception) {
            $this->logger->error('Company registration failed.', ['exception' => $exception]);
            $this->messages->addErrorMessage((string) __('Your request could not be saved.'));

            return $redirect->setPath('company/account/create');
        }

        $this->messages->addSuccessMessage(
            (string) __('Thank you! We\'re reviewing your request and will contact you soon.')
        );

        return $redirect->setPath('customer/account/login');
    }
}
