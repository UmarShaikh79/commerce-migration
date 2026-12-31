# 27. Returns

Status: **approved** 2026-12-30. Follows [page 0](00-governance-and-code-format.md) and
[page 1](01-commerce-modules.md) (component 4).

## 1. What Open Source already does
Credit memos refund money. A customer cannot ask to send something back.

## 2. What the module adds

| Case | What happens |
|---|---|
| Store has returns, or had them switched on | The module is added |
| Customer or guest, from an order | Asks for shipped items with reason, condition, resolution, a comment, a contact email and pictures |
| Product set not to be returned | Left out; "Use config" follows the store setting |
| Units already returned, asked for or refunded | Cannot be asked for again |
| Store works through a return | Sets authorized, returned and approved quantities and a status per item; the return follows its items |
| Approved units | Counted on the order line |
| Comment | Kept as history; may be hidden from the customer or emailed; the customer can answer |
| Parcel | Customer or store adds a carrier and tracking number once items are authorized |
| Store opens a return | From the returns list or the order page |
| Admin | List with search and mass close, printable sheet, return fields and their choices |
| Email | Received, status changed, store comment, customer comment; guest templates; copies |
| Settings | On and off, per product default, return address, emails, carriers allowed for returns |
| API | Commerce's return addresses and field names, a customer's own list, and the description of the return fields |
| GraphQL | Commerce's names: a customer's returns and returnable items, request, comment, add and remove tracking |

## 3. Data
The `magento_rma*` tables keep their names, columns and values, as do the settings, email template ids and
permissions. Reasons, conditions and resolutions stay options of the return item attributes. Old `rma/returns/*`
links still open the return.

## 4. Deliberate differences
- Refunded units cannot be returned. Commerce still offers them.
- New pictures are kept outside the web folder. Pictures of a converted store are read where Commerce kept them.
- A save is all or nothing.
- Admin screens are plain tables and forms, not Commerce's grids and tabs.

## 5. Not built
- Shipping labels made by UPS, USPS, FedEx or DHL, and the API that downloads them (each needs a carrier account)
- In GraphQL: `is_returnable` on products, and sending a picture or file with a request

## 6. Checked
Return status: identical to Commerce for all 1,554 mixes of up to four line statuses.

GraphQL and the field description were tried on the test store: request, comment, tracking number added and removed
once authorized, a guest and an unknown return refused. They were not compared with a running Commerce store.

## Change log
- 2026-12-29: first draft, written after the first build; approved by the owner 2026-12-29.
- 2026-12-30: rebuilt to match Commerce; rewritten; approved by the owner 2026-12-30.
- 2026-12-30: security fix after the audit: return files are moved from `pub/media/rma_item` to `var/rma_item` on `setup:upgrade`; a deployment must keep and back up that folder. Asked for by the owner.
- 2026-12-31: GraphQL and the API that describes the return fields added and tried. To be reviewed.
