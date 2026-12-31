# 13. Company accounts

Status: **approved**. Follows [page 0](00-governance-and-code-format.md) and [page 1](01-commerce-modules.md).
Component 16 in [components.yaml](../components.yaml). It comes first in practice: company credit (17) and
requisition lists (21) depend on it.

## 1. What a store may hold
Evidence: **D** = seen in Commerce databases. **P** = seen in projects' own modules. **A** = Adobe's public
documentation. No Adobe code was read for this page. Counts and names found in one project belong in that project's
reports, never on this page.

What the design must cope with (D, P):

| A store may have | So |
|---|---|
| Many companies, most without users (loaded from another system) | Screens and imports are paged; no step runs one query per company |
| Companies with very many users | A check reads one user's rows only |
| Far more role and permission rows than users with a role | Those rows are kept and never loaded in bulk |
| Its own company statuses | Each project declares what they allow (section 6) |
| Membership rows with company 0, for customers in no company | Those customers are treated as outside every company |
| Users who were never given a role | Each project decides what they may do (section 6) |
| Its own columns and tables beside the standard ones | They are kept, and the upgrade lists them |

## 2. Scope
In: companies, their users, the structure tree, roles and permissions, the company administrator, the sales
representative, per company payment and shipping method choice, the link from orders to companies, admin screens,
account pages, emails and the API.

Out: company credit (component 17), shared catalogs (18, not used), quotes (19, off), purchase orders (20, off),
requisition lists (21), and the project's own additions (section 4).

## 3. Data
Same tables, same names, same rows. No new tables.

| Table | Holds |
|---|---|
| `company` | the company, its status, address, customer group, sales representative, administrator |
| `company_advanced_customer_entity` | which customer belongs to which company, job title, status |
| `company_structure` | the tree of users and teams |
| `company_team` | teams |
| `company_roles`, `company_permissions`, `company_user_roles` | roles, their allow or deny rows, who has one |
| `company_order_entity` | which company an order belongs to |
| `company_payment`, `company_shipping` | methods a company may use |

Keys to `customer_entity`, `sales_order`, `admin_user` and the directory tables stay as they are (D).

## 4. A project's own additions
A project may add columns and tables to company accounts, and modules that call Adobe's company classes.

| Part | Belongs to |
|---|---|
| Added columns and own tables | The project's modules ([page 4](04-custom-modules.md)); kept, not declared here |
| Calls to Adobe's company classes | Page 4: each is pointed at this component's interfaces |

So the component is not finished for a project when its screens work. It is finished when that project's modules
compile and behave against it. Its interfaces offer the same operations with our own names and namespace.

## 5. What is built, and matches Commerce

| Area | Built |
|---|---|
| Admin: Customers > Companies | Grid with status, filters and mass actions; create and edit; administrator (a new account is made for an unknown email), sales representative, payment and shipping methods; approve, reject, block, delete |
| Admin: elsewhere | Company on the customer; company column in the customer and order grids; company on the order page |
| Settings | Company accounts on or off, registration allowed, default payment and shipping methods, email sender and copies, captcha on registration |
| Registration and sign in | Company sign up page; inactive users and rejected or pending companies cannot sign in |
| Account: profile, structure, users, roles | Each shown and changeable only with its right, and only for the user's own part of the tree; invitations for customers who already have an account |
| Orders | Seeing, printing and reordering follow the order rights; blocked companies and users without the right cannot order; allowed methods only |
| Emails | Invitation, registration, status change, user active or locked, administrator, sales representative |
| REST | Commerce's company, team, hierarchy, role and role assignment routes, `company_attributes` on customers, `company_order_attributes` on orders |
| GraphQL | Commerce's company query, availability checks and the company, team, structure, user and role changes |

A store's company accounts are on when `btob/website_configuration/company_active` is set, as with Commerce. The
value is in the migrated data; while it is off no company rule applies.

## 6. Design
Module `CommerceMigration_Company`, kept under `magento/` in the tool and added only when the data calls for it.

Rules:
- A permission check reads one user's role only; it never loads all rows of a company.
- A user sees and changes only their own company, and below their own place in the tree.
- A shopper can never put an account into a company through the API.
- The module knows the standard statuses: pending, active, rejected, blocked. An unknown status allows nothing.

Each project decides the rest in `migration/company.yaml`:

```yaml
statuses:
  10: {label: Example, can_login: true, can_order: false}
websites:                          # only where a website differs
  second_site:
    statuses:
      10: {can_order: true}
role_for_members_without_one: ''   # a role name, or '' to allow such users nothing
```

A company belongs to no website, so statuses are declared once. A website may change the name or what a declared
status allows: login follows the customer's website, ordering the website ordered on. An administrator placing an
order for a status that only one website lets log in is refused by the permission check.

The upgrade stops while the data holds a status that is not declared, or users without a role and no decision. It
lists company tables and columns the module does not use. The file is the source; the upgrade writes it into the
store's settings on every run.

## 7. Differences from Commerce

| Difference | Meaning for a project |
|---|---|
| Account pages are plain forms, without popups or a drag and drop tree | Same actions, different look; a theme may restyle them |
| The users list has no search or filters | |
| An invitation is accepted by signing in and pressing a button, within 7 days | |
| One email covers every status change | A project with its own wording edits the template |
| A company's administrator cannot change a user's email | The user changes it in their own account |
| REST routes ask for this module's admin rights, not `Magento_Company` ones | Grant them to the integrations that call these routes |

## 8. Proof
Done on a test store with test companies: registration to sign in, users, invitations, roles, teams, order rights,
method limits, emails, REST, GraphQL, the admin screens, and the module's unit tests.

Compared side by side with a running Commerce store, with the same test users in both:

- What each user may do, sign in and ordering, for every company status: 304 answers. They match for every user who
  can sign in. For a user who cannot sign in (inactive, or a pending or rejected company) ours also refuses every
  right, where Commerce's permission check alone still says yes.
- Payment and shipping method choices, with both store defaults: 72 answers, all the same.

Not checked:
- Screens, emails, REST and GraphQL answers were not compared with Commerce side by side.
- Captcha with real keys, more than one website, and speed on a full set of data. The structure page shows the
  whole tree at once.
- On each migrated copy: every company table has the same rows and contents as before the upgrade.

The module's tables follow the B2B schema of one Commerce version. Other versions are not yet verified; the
upgrade's list of unused tables and columns shows where one differs.

## Sources
- Adobe Commerce: [company accounts](https://experienceleague.adobe.com/en/docs/commerce-admin/b2b/companies/account-companies)
- Adobe Commerce: [create a company](https://experienceleague.adobe.com/en/docs/commerce-admin/b2b/companies/account-company-create)
- Adobe Commerce: [company users](https://experienceleague.adobe.com/en/docs/commerce-admin/b2b/companies/users/account-company-users)
- Adobe Commerce: [B2B APIs](https://developer.adobe.com/commerce/webapi/rest/b2b/)

## Change log
- 2026-12-27: first draft.
- 2026-12-27: approved by the owner, with the proposed answers in section 9.
- 2026-12-27: added the status names, found in the project's modules; status back to draft.
- 2026-12-27: approved by the owner.
- 2026-12-28: made general: project counts and status names removed; per project settings added. Draft again.
- 2026-12-28: approved by the owner.
- 2026-12-29: account pages for profile, users, roles and structure, order and login checks, payment and shipping limits, emails, API and admin delete and settings built. To be reviewed.
- 2026-12-29: the owner removed the client or lawyer sign-off before release.
- 2026-12-30: registration, invitations, teams, order rights, admin parts, REST routes and GraphQL added and tested; differences listed. Draft until approved.
- 2026-12-30: approved by the owner.
- 2026-12-30: security fix after the audit: the GraphQL createCompany mutation asks for the registration captcha when it is on. Asked for by the owner.
- 2026-12-30: a website may change what a status allows. To be reviewed.
- 2026-12-31: compared with Commerce side by side; the "Quotes" permission group, which was missing from the role form, added. To be reviewed.
