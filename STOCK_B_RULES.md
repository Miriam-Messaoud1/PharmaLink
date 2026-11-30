# Stock B module - Batches & stock levels (BATCH + STOCK)

Owner: Miriam. Join used for CRUD: `stock JOIN batch JOIN product (JOIN warehouse, organization)`.
Relations: PRODUCT 1-N BATCH, BATCH 1-N STOCK, WAREHOUSE 1-N STOCK, ORGANIZATION 1-N STOCK.

## Files
- Models: `Models/Batch.php`, `Models/Stock.php`
- Controllers: `Controllers/BatchC.php`, `Controllers/StockC.php`, `Controllers/AuditC.php` (shared audit helper)
- Back office (admin): `Views/back/` stock, add_stock, edit_stock, delete_stock, adjust_stock, transfer_stock, batches, add_batch, edit_batch, delete_batch, allocate (FEFO preview)
- Front office (owner / manager / staff of an organization): `Views/front/` stock, add_stock, edit_stock, delete_stock, adjust_stock, transfer_stock, batches, add_batch
- Shared forms: `Views/shared/stock_fields.inc.php`, `Views/shared/batch_fields.inc.php`
- Database: `database/schema.sql` (UNIQUE and CHECK added on batch/stock) + `database/seed_stock_b.sql` (test products, warehouses, batches, stock)

## CRUD
| | Back office (admin) | Front office |
|---|---|---|
| STOCK | create, read, update, delete, adjust, transfer - all organizations | same, but ONLY the rows of my organization; owner/manager write, staff read |
| BATCH | create, read, update, delete | read (with MY quantities only) + register a new batch |

## Basic business rules
| # | Rule |
|---|------|
| S1 | Batch number: 2-60 characters (letters, digits, - and /), unique per product (DB UNIQUE + PHP check) |
| S2 | Expiry date must be after the manufacture date (DB CHECK + PHP + JS) |
| S3 | Manufacture date cannot be in the future |
| S4 | A batch that is already expired cannot be registered, and an expired batch cannot receive new stock |
| S5 | Quantity is a whole number from 0 to 1,000,000 and can never be negative (DB CHECK + PHP + JS) |
| S6 | One stock row per (organization, warehouse, batch): the same batch in the same warehouse is updated, not duplicated |
| S7 | The warehouse of a stock row must belong to the same organization (warehouse is optional: "kept in the shop") |
| S8 | A stock row can only be deleted when its quantity is 0 |
| S9 | A batch cannot be deleted while it is held in stock or used in an order; its number/dates cannot change once shipped in an order (traceability) |
| S10 | The product of a batch never changes after creation |
| S11 | Front office: only owners and managers of an APPROVED organization can change stock; staff and pending organizations are read-only; every row is checked against the organization of the logged user |
| S12 | Every create / update / delete / adjust / transfer is written to AUDIT_LOG (who, old value, new value) |

## Advanced business rules
| # | Rule | Where |
|---|------|-------|
| A1 | **Expiry status**: each batch is `ok`, `expiring` (within 90 days) or `expired`, shown as a coloured badge, filterable, and counted on the dashboard cards | helpers.php `expiryStatus()`, StockC::stats |
| A2 | **FEFO (first expired, first out)**: `allocate()` chooses the batches that expire first, skips expired batches, and splits an order over several batches (one ORDER_LINE per batch) | StockC::allocate + back office "FEFO preview" |
| A3 | **ACID quantity change**: `adjustQuantity()` runs in a transaction with `SELECT ... FOR UPDATE`; two users changing the same row at the same time cannot make it negative (tested: 6 simultaneous removals of 100 from 300 -> exactly 3 accepted) | StockC::adjustQuantity |
| A4 | **Atomic consume**: `consume()` allocates and removes the quantity from all batches in ONE transaction: all or nothing | StockC::consume |
| A5 | **Warehouse transfer**: moves a quantity between two warehouses of the same organization in one transaction (source decreased, target increased or created) | StockC::transfer |
| A6 | **Organization isolation**: an organization never sees or changes another organization's stock or quantities | scope parameter in StockC |

## How the other modules must use Stock (agreement for the team)
Nobody writes to the `stock` table directly. Call:
```php
$stockC = new StockC();
$stockC->adjustQuantity($stockId, -5, $membershipId);          // + or - a quantity on a known row (returns ['ok'=>..])
$stockC->allocate($productId, $orgId, 150);                    // preview : which batches / how many (no change)
$stockC->consume($productId, $orgId, 150, $membershipId);      // allocate + remove, atomic -> ['lines' => [...]]
```
`consume()` returns one line per batch: the Orders module creates one ORDER_LINE per returned line (`batch_id`, `quantity`).
If the caller already opened a transaction (`beginTransaction`), these methods reuse it and the caller commits.

---

# Bonus entity: SHORTAGE_REPORT (Stock B)

A pharmacy or supplier tells the central pharmacy it is running short of a product.

**JOIN used** (`ShortageC::baseSelect`): `shortage_report` INNER JOIN `product`, `organization`, `membership`, `user` (who reported it), plus a sub-query: units of that product still available (not expired) in the *other* organizations.

| Rule | Description |
|------|-------------|
| H1 | Only a member of an **approved** organization can file a report (front office). |
| H2 | One **open** report per (product, organization): no duplicates. Re-opening a resolved report is refused if another open one exists. |
| H3 | Quantity needed is optional, a whole number between 1 and 1 000 000; note max 500 characters (JS + PHP). |
| H4 | Front office: a user only sees / edits / deletes the reports of **their own organization**; only **open** reports can be edited or deleted (a resolved one is history). |
| H5 | Back office (admin): sees all reports, can add, edit, resolve, reopen and delete any. |
| H6 | Every create / update / resolve / reopen / delete is written in the audit log inside the same transaction. |
| H7 (advanced) | **Automatic resolution**: when stock of the product goes up in that organization (add stock, edit stock, adjust +N), the open report closes by itself if the non-expired quantity held now covers the quantity needed (`ShortageC::autoResolve`, same transaction as the stock change, action `auto_resolve`). Expired batches do not count. |

Files: `Models/Shortage.php`, `Controllers/ShortageC.php`, `Views/back/{shortages,add_shortage,edit_shortage,set_shortage,delete_shortage}.php`, `Views/front/{shortages,add_shortage,edit_shortage,delete_shortage}.php`, `Views/shared/shortage_fields.inc.php`.
