# CMS page tree

Module `CommerceMigration_CmsHierarchy`, folder `magento/CommerceMigration/CmsHierarchy/`. Design page: `docs/areas/28-cms-page-tree.md`.

Pages arranged in trees with their own addresses, menus and pager, per website and store view.

**Look here for business logic about:** page addresses and page menus.

## Where to change things

| To change | Go to |
|---|---|
| Addresses | Service/AddressResolver.php |
| Menu contents | Service/MenuBuilder.php |
| Which tree a store uses | Service/ScopeTree.php |

## Rules to keep

- Call Service/TreeCache.php after changing a tree.

## Facts from the code

- Tables: `magento_versionscms_hierarchy_node`, `magento_versionscms_hierarchy_metadata`, `magento_versionscms_hierarchy_lock`, `magento_versionscms_increment`, `cms_page`
- Settings groups: `cms/hierarchy`
- Admin address: `hierarchyadmin/`
- Tests: 4 files in `Test/Unit/`

## Services

Plugin these from your own module.

### `Service/AddressResolver.php`
Reads an address of the storefront: a node opens its page, a folder leads to what is first below it.
- `resolve(string $identifier, int $storeId): Address`

### `Service/CurrentNode.php`
The node the visitor is on. A page opened by its own address counts as its first place in the tree.
- `get(): ?Node`

### `Service/HeadLinks.php`
The related pages named in the head of a page, when the top of its tree asks for them.
- `links(Node $current, array $tree): array`

### `Service/MenuBuilder.php`
The part of the tree a page shows as its menu, following the settings of the top of its tree.
- `build(Node $current, array $tree): ?Menu`

### `Service/PageNodes.php`
A CMS page's places in the trees, as set on the page itself.
- `assign(int $pageId, string $identifier, array $storeIds, array $parents): void`
- `addToTop(int $pageId, string $identifier, array $storeIds): void`
- `removeFromTop(int $pageId): void`
- `rename(int $pageId, string $identifier): void`

### `Service/PagerBuilder.php`
Builds the page links from the settings of the nearest node above that sets them.
- `build(Node $current, array $tree): ?Pager`

### `Service/ScopeManager.php`
Whole trees: copying one to other places, emptying, and going back to the parent's tree.
- `copy(Scope $source, array $targets): void`
- `delete(array $scopes): void`
- `useParent(Scope $scope): void`

### `Service/ScopeTree.php`
Which tree a place uses: its own, else its website's, else the one used everywhere.
- `effective(Scope $scope): Scope`
- `forStore(int $storeId): array`

### `Service/TreeCache.php`
Drops cached pages and blocks after the tree changes, so menus and addresses are current.
- `clean(): void`

### `Service/TreeSaver.php`
Saves the tree of one place as the admin arranged it.
- `save(Scope $scope, array $rows, array $removed): void`

### `Service/TreeValidator.php`
Checks a submitted tree and works out the address of every node.
- `arrange(array $drafts, array $pages): array`

## What it hooks into

- `Magento\Framework\View\FileSystem` → `Plugin\FindWidgetTemplate` (adminhtml)
- `Magento\Cms\Block\Page` → `Plugin\AddTreeCrumbs` (frontend)
- event `cms_page_save_before` → `Observer\PrepareHierarchy`
- event `cms_page_save_after` → `Observer\SavePageNodes`
- event `store_delete_after` → `Observer\DeleteStoreTree`
- event `website_delete_after` → `Observer\DeleteStoreTree`
- event `cms_controller_router_match_before` → `Observer\RouteAddress` (frontend)
- event `page_block_html_topmenu_gethtml_before` → `Observer\TopMenu` (frontend)
