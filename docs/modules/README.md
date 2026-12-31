# Module guides

One guide per module of `magento/CommerceMigration/`, each in the module's own `README.md`. A module is installed only when a store's data needs it.

## Before you write any code

1. **Find the module** in the table below and read that one guide. Do not read the others.
2. **Check for a setting.** Many business choices are store settings or data (statuses, limits, amounts). Then no code is needed.
3. **Put a store's own logic in the store's own module** (`app/code/<Vendor>/<Module>`), as a plugin or observer on the services listed in the guide.
4. **Never edit a `CommerceMigration` module inside a store.** These modules serve every store, and the tool installs them from its own copy.
5. **No store names, statuses or rules** go into the tool.

If no module fits, the logic belongs to the store itself: keep it in the store's own module.

## Which module?

| The business logic is about | Module |
|---|---|
| which admin actions are recorded; how long the log is kept | [Admin action log](../../magento/CommerceMigration/AdminLog/README.md) |
| which admin may see or change which website; which admin pages a limited role may open | [Admin roles limited to websites or stores](../../magento/CommerceMigration/AdminRoleLimits/README.md) |
| when a category is open for sale; what the shopper sees before and after a sale | [Sale events on categories](../../magento/CommerceMigration/CatalogEvents/README.md) |
| which customer group may see a category or its prices; what a guest may buy | [Category permissions](../../magento/CommerceMigration/CategoryPermissions/README.md) |
| which products belong in a category automatically | [Categories filled by rules](../../magento/CommerceMigration/CategoryRules/README.md) |
| page addresses and page menus | [CMS page tree](../../magento/CommerceMigration/CmsHierarchy/README.md) |
| what each company status allows (login, order); who in a company may do what; which payment or shipping methods a company may use | [Company accounts (B2B)](../../magento/CommerceMigration/Company/README.md) |
| how much a company may buy on account; what happens to credit on refund or cancel | [Company credit, "Payment on Account"](../../magento/CommerceMigration/CompanyCredit/README.md) |
| extra registration, account, address or checkout fields | [Custom customer and address fields](../../magento/CommerceMigration/CustomerAttributes/README.md) |
| which customers belong to a segment | [Customer segments](../../magento/CommerceMigration/CustomerSegments/README.md) |
| which banner or block a visitor sees | [Dynamic blocks](../../magento/CommerceMigration/DynamicBlocks/README.md) |
| how a gift card is created, sent, spent or refunded; code format and expiry | [Gift cards](../../magento/CommerceMigration/GiftCard/README.md) |
| registry types and who may buy from a registry | [Gift registry](../../magento/CommerceMigration/GiftRegistry/README.md) |
| what wrapping costs and where it is offered | [Gift wrapping and printed cards](../../magento/CommerceMigration/GiftWrapping/README.md) |
| who may register and who invited them | [Invitations](../../magento/CommerceMigration/Invitations/README.md) |
| how many wish lists a customer may have, public or private | [Multiple wish lists](../../magento/CommerceMigration/MultipleWishlist/README.md) |
| who may ask for or approve a quote; how an offered price is applied; when a quote expires | [Negotiable quotes (B2B)](../../magento/CommerceMigration/NegotiableQuote/README.md) |
| which orders are archived and when | [Order archive](../../magento/CommerceMigration/OrderArchive/README.md) |
| when an order needs approval and who approves; approval limits by amount, items or shipping | [Purchase orders and approval rules (B2B)](../../magento/CommerceMigration/PurchaseOrder/README.md) |
| who gets a reminder and when | [Reminder emails](../../magento/CommerceMigration/Reminders/README.md) |
| reorder lists and ordering by SKU | [Requisition lists and quick order](../../magento/CommerceMigration/RequisitionList/README.md) |
| what may be returned and the return steps | [Returns (RMA)](../../magento/CommerceMigration/Returns/README.md) |
| how points are earned, spent and expire | [Reward points](../../magento/CommerceMigration/RewardPoints/README.md) |
| timed price or content changes | [Scheduled changes](../../magento/CommerceMigration/ScheduledContent/README.md) |
| which data is exported or imported and how often | [Scheduled import and export](../../magento/CommerceMigration/ScheduledJobs/README.md) |
| which company sees which products and prices | [Shared catalogs (B2B)](../../magento/CommerceMigration/SharedCatalog/README.md) |
| how store credit is added and spent | [Store credit](../../magento/CommerceMigration/StoreCredit/README.md) |
| which products are recommended next to others | [Related product rules](../../magento/CommerceMigration/TargetRules/README.md) |
| A small fix: a website that is linked to no stock no longer breaks the storefront or the indexer. | [Websites with no stock](../../magento/CommerceMigration/UnlinkedWebsite/README.md) |

## Rules for code in this project

See [the code format page](../areas/00-governance-and-code-format.md): early returns, no compound conditions, data objects and mappers,
SQL only in resource models, doc blocks, unit tests for services.
