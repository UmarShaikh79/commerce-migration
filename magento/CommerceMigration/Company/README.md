# Company accounts (B2B)

Module `CommerceMigration_Company`, folder `magento/CommerceMigration/Company/`. Design page: `docs/areas/13-company-accounts.md`.

Companies, their users, teams, roles, statuses, allowed payment and shipping methods.

**Look here for business logic about:** what each company status allows (login, order); who in a company may do what; which payment or shipping methods a company may use.

## Where to change things

| To change | Go to |
|---|---|
| A project's own status | migration/company.yaml in the store; no code. Read by Model/StatusPool.php |
| A new role permission | add to the `resources` argument of Model/ResourcePool.php in your own di.xml |
| Ordering rules | Service/OrderGuard.php (assertMayOrder) |
| Allowed methods | Service/MethodFilter.php |

## Rules to keep

- A user touches their own company only: go through Service/CompanyAccess.php.
- Check rights with Service/PermissionChecker.php.

## Facts from the code

- Tables: `company`, `company_advanced_customer_entity`, `company_structure`, `company_team`, `company_roles`, `company_permissions`, `company_user_roles`, `company_order_entity`, `company_payment`, `company_shipping`
- Settings groups: `btob/default_b2b_payment_methods`, `btob/default_b2b_shipping_methods`, `btob/website_configuration`, `company/email`, `company/general`, `recaptcha_frontend/type_for`
- Admin address: `commerce_company/`
- Storefront address: `company/`
- REST: 21 routes in `etc/webapi.xml`
- GraphQL: `etc/schema.graphqls`
- Tests: 20 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AccountService.php`
What a company user does with the company itself and its roles. Every action checks the user's own right first.
- `require(int $customerId, string $resource): int`
- `can(int $customerId, string $resource): bool`
- `saveProfile(int $customerId, array $values): void`
- `saveRole(int $customerId, int $roleId, string $name, array $allowed): int`
- `deleteRole(int $customerId, int $roleId): void`
- `assertRole(int $companyId, int $roleId): void`
- `findCustomer(string $email, int $websiteId): int`

### `Service/AdministratorAccount.php`
Creates the administrator's account when the store enters an email nobody has yet.
- `ensure(array $post): void`

### `Service/AdministratorService.php`
Gives a company its administrator, who is the root of its structure.
- `assign(int $companyId, int $customerId): void`

### `Service/CompanyAccess.php`
The guard every account action calls: a user touches their own company only.
- `assertMember(int $customerId, int $companyId): void`

### `Service/CompanySaveService.php`
Saves a company from the admin form, with its administrator, or nothing at all.
- `save(CompanyInput $input): int`

### `Service/CustomerCompanyService.php`
The company chosen on the customer's admin page.
- `change(int $customerId, int $companyId): void`

### `Service/Invitation.php`
The signed code of an invitation sent to an existing customer. It names who was invited, where to and until when, so nothing has to be stored.
- `code(array $values): string`
- `read(string $code): array`

### `Service/Mailer.php`
Company notices. A mail that fails never stops the change.
- `sendToStore(string $template, int $storeId, array $values): bool`
- `link(string $path, array $query=…): string`
- `send(string $template, int $customerId, array $values): bool`

### `Service/MemberService.php`
Users joining and leaving a company.
- `add(int $customerId, int $companyId, string $jobTitle=…): void`
- `remove(int $customerId): void`

### `Service/MethodFilter.php`
The payment and shipping methods a company may use.
- `isAllowed(string $kind, int $customerId, string $code): bool`

### `Service/MethodSettings.php`
The method fields of the admin company form.
- `save(int $companyId, array $post): void`
- `values(int $companyId): array`

### `Service/OrderGuard.php`
Decides whether a member of a company may place an order.
- `assertMayOrder(int $customerId, ?int $websiteId=…): void`

### `Service/OrderVisibility.php`
Company rights over orders: their own need "view orders", a subordinate's needs "view orders of subordinate users", another member's needs "view all orders".
- `isCompanyUser(int $customerId): bool`
- `canViewOwn(int $customerId): bool`
- `canViewOthers(int $customerId, int $ownerId): bool`

### `Service/PeopleNotice.php`
Tells the administrator of a company when the people around it change.
- `administrator(string $company, int $former, int $assigned): void`
- `representative(AbstractModel $company, int $userId): void`

### `Service/PermissionChecker.php`
Refuses unless the member is active, the company may log in and a role of theirs allows the resource.
- `isAllowed(int $customerId, string $resourceId): bool`

### `Service/RegionService.php`
Makes the state of a company address match the directory, as a customer address does.
- `apply(array $values): array`

### `Service/RegistrationService.php`
A visitor asks for a company account: the company waits for the store's approval.
- `register(array $post): int`

### `Service/StatusService.php`
The columns that change with a company's status.
- `values(int $status): array`
- `changeMany(array $companyIds, int $status): int`

### `Service/StructureService.php`
Changes to the company tree that keep it one tree per company.
- `addTeam(int $teamId, int $parentId): int`
- `place(int $customerId, int $parentId): void`
- `addCustomer(int $customerId, int $parentId): int`
- `move(int $structureId, int $parentId): void`
- `remove(int $structureId): void`

### `Service/SubtreeService.php`
The part of the company tree a user works with: their own place and what is below it. The administrator sits at the top, so theirs is the whole company.
- `nodes(int $customerId): array`
- `userIds(int $customerId): array`
- `node(int $customerId, int $structureId): array`
- `assertBelow(int $customerId, int $userId): void`

### `Service/TeamService.php`
Teams and places in the company tree, changed by a company user.
- `create(int $actorId, int $parentId, string $name, string $description): int`
- `update(int $actorId, int $structureId, string $name, string $description): void`
- `delete(int $actorId, int $structureId): void`
- `move(int $actorId, int $structureId, int $parentId): void`

### `Service/UserService.php`
What a company user with the right to manage users does with other users.
- `add(int $actorId, UserInput $input, int $websiteId): string`
- `update(int $actorId, int $userId, UserInput $input): void`
- `deactivate(int $actorId, int $userId): void`
- `accept(int $customerId, string $code): void`

## What it hooks into

- `Magento\Customer\Model\Customer\DataProviderWithDefaultAddresses` → `Plugin\CustomerFormData` (adminhtml)
- `Magento\Sales\Model\ResourceModel\Order\Grid\Collection` → `Plugin\AddGridCompany` (adminhtml)
- `Magento\Customer\Model\ResourceModel\Grid\Collection` → `Plugin\AddGridCompany` (adminhtml)
- `Company\Model\ResourceModel\Company` → `Plugin\NotifyStatus`
- `Company\Service\MemberService` → `Plugin\NotifyMember`
- `Magento\Shipping\Model\Shipping` → `Plugin\FilterShipping`
- `Magento\Sales\Api\OrderRepositoryInterface` → `Plugin\AddOrderCompany`
- `Magento\Quote\Model\QuoteManagement` → `Plugin\GuardOrder` (frontend)
- `Magento\Customer\Api\AccountManagementInterface` → `Plugin\GuardLogin` (frontend)
- `Magento\Sales\Controller\AbstractController\OrderViewAuthorization` → `Plugin\OrderAccess` (frontend)
- `Magento\Sales\Controller\Order\History` → `Plugin\GuardOrderHistory` (frontend)
- `Magento\Sales\Block\Order\Recent` → `Plugin\HideOrderBlocks` (frontend)
- `Magento\Sales\Block\Reorder\Sidebar` → `Plugin\HideOrderBlocks` (frontend)
- `Magento\Quote\Model\QuoteManagement` → `Plugin\GuardOrder` (graphql)
- `Magento\Customer\Api\AccountManagementInterface` → `Plugin\GuardLogin` (graphql)
- `Magento\Customer\Api\CustomerRepositoryInterface` → `Plugin\CustomerCompanyAttributes` (graphql)
- `Magento\Quote\Model\QuoteManagement` → `Plugin\GuardOrder` (webapi_rest)
- `Magento\Customer\Api\AccountManagementInterface` → `Plugin\GuardLogin` (webapi_rest)
- `Magento\Customer\Api\CustomerRepositoryInterface` → `Plugin\CustomerCompanyAttributes` (webapi_rest)
- `Magento\Quote\Model\QuoteManagement` → `Plugin\GuardOrder` (webapi_soap)
- `Magento\Customer\Api\AccountManagementInterface` → `Plugin\GuardLogin` (webapi_soap)
- `Magento\Customer\Api\CustomerRepositoryInterface` → `Plugin\CustomerCompanyAttributes` (webapi_soap)
- event `adminhtml_customer_save_after` → `Observer\SaveCustomerCompany` (adminhtml)
- event `sales_model_service_quote_submit_success` → `Observer\LinkOrder`
- event `payment_method_is_active` → `Observer\FilterPayment`
- event `controller_action_predispatch_company_account_createpost` → `Observer\CheckCaptcha` (frontend)
