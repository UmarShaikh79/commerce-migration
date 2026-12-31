# 33. Category rules and scheduled import/export

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 15).

## 1. What Open Source already does
Products are put in categories by hand; import and export are started by hand.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has categories filled by rules | The rules are applied every night: matching products are added, others removed; a rule that matches nothing changes nothing |
| Condition on a choice attribute | Matched by the option label |
| Admin | Catalog > Category Rules: add, preview the changes, apply, delete |
| Products picked by hand | Catalog > Merchandiser: search or SKU to add, remove, set positions, sort by name, SKU, price, age or stock |
| Store has scheduled jobs | Daily, weekly or monthly export or import, on this server (under `var`) or on an FTP server |
| A job fails | Its receiver gets an email, with copies to the listed addresses |
| Admin | System > Scheduled Import/Export: add, run now, delete |

## 3. Data
`visual_merchandiser_rule` and `magento_scheduled_operations` keep their names, columns and values.

## 4. Not built yet
- The merchandiser's tiles with drag and drop, sorting by colour or special price, re-sorting by itself
- Support tools: they collect diagnostics for Adobe support, so no replacement is planned
- `magento_salesrule_filter`: an internal speed index of cart price rules, not needed

## 5. To confirm against a running Commerce store
Whether the rules of the merchandiser hide out of stock or disabled products; the meaning of the job frequency and file settings.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-31: merchandiser screen, FTP jobs and failure emails. Commerce offers local folders and FTP only, so there is no
  SFTP. To be reviewed.
