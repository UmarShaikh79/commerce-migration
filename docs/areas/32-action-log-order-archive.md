# 32. Admin action log and order archive

Status: **approved** 2026-12-29. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 14).

## 1. What Open Source already does
No record of what admin users do; every order stays in the order lists.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has logged actions | Changes admin users submit, with the values before and after, opened records and reports, logins and refused logins are recorded; System > Action Log shows them and exports CSV or XML. Passwords, keys, secret settings and gift card codes are never stored |
| Choosing what is recorded | Ticked on the Action Log screen; kept in `admin/magento_logging/actions`, so a store's earlier choice applies |
| Older than the rotation lifetime | Removed every night |
| Archive switched on | Finished orders past the age move, with invoices, shipments and credit memos, out of the lists each night |
| An archived order is saved again | It returns to the lists |
| Orders picked on the order list | "Move to archive" moves those in an allowed status, whatever their age |
| Admin | Sales > Order Archive: archive now, open, restore |

## 3. Data
The `magento_logging_event*` and `magento_sales_*_grid_archive` tables keep their names, columns and values.
Settings keep their paths. Grid columns a store added itself are not copied to the archive.

## 4. Not built yet
- Logged changes for actions outside the parts listed on the screen go under "Other screens"
- A "Move to archive" button on the order view page; only the order list has it

## 5. To confirm against a running Commerce store
The meaning of the stored `action` and `info` values of old log rows.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-31: before and after values, and CSV export. To be reviewed.
- 2026-12-31: opened records, choosing what is recorded, XML export, archiving chosen orders. To be reviewed.
