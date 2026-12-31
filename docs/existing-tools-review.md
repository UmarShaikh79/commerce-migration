# Review of the existing downgrade SQL

Read 2026-12-26: [opengento](https://github.com/opengento/magento2-downgrade-ee-ce) (MIT, 13 files) and
[DeployEcommerce](https://github.com/DeployEcommerce/magento2-ee-to-community-tool) (MIT, 12 files).
The findings come from an automated reading of the SQL. Nothing was run against a database, so check each
point against the file before building on it. No SQL has been copied yet; add attribution when it is.

## What they do
- Re-key `row_id` tables in place (product, category, CMS, price rules), drop staging columns and sequence tables.
- Drop about 95 Commerce tables, plus store credit, gift card, reward and gift wrapping columns on quotes and sales.

## Risks found, and what our engine does instead

| Risk in the existing SQL | Our design |
|---|---|
| Gift card, store credit and reward data dropped with no export | Export first; stop without a recorded decision |
| Product, category and CMS keep the highest version, even a future one; price rules keep the active one | One rule everywhere: the version active at a fixed cutover time. Export the others |
| Price rule `from_date` and `to_date` overwritten with version dates | Do not overwrite; report differences |
| Orphan stock items, links, category assignments and URL rewrites deleted silently | Count and list them before removal |
| In-place changes, not atomic; a failure leaves the database half converted | Work on a disposable copy; restart from a fresh dump |
| Attribute delete by code across every entity type can remove custom attributes | Match entity type and owning module |
| Admin role website restrictions dropped (opengento), so roles may widen | Report affected roles; a person decides |
| `cms_page.website_root` and wishlist names and visibility lost | Report and export |
| Unique key on wishlist can fail for customers with several lists | Check and resolve before converting |
| Sequence values not carried to auto-increment | Set the counter from the sequence table, so deleted ids are not reused |
