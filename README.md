# PharmaLink - course structure version (front office + back office)

Same features as the original PharmaLink zip, rewritten like the course (chapters 4-7), plus full USER management.

    config.php                 class config -> getConnexion() (PDO singleton, try/catch)
    helpers.php                session hardening, CSRF, flash messages, access guards
    Models/                    User, Organization, Membership (private attributes + getters/setters, no SQL)
    Controllers/UserC.php      CRUD + JOINs + login + register owner (transaction)
    Controllers/OrganizationC.php   list / approve / suspend (+ AUDIT_LOG) / counters
    Views/front/               login, register, dashboard (My space + team), profile, close account,
                               organization_edit (owner), logout
    Views/back/                dashboard, users (list/search/filter, add/edit/delete/activate),
                               organizations (list/search/add/edit/delete, approve/suspend)   (role "admin" only)
    BUSINESS_RULES.md          basic + advanced business rules (draft for the coaching session)
    database/schema.sql        27 tables + central pharmacy + admin + sample data

    Stock B (BATCH + STOCK)    Models/Batch, Stock - Controllers/BatchC, StockC, AuditC
                               Views/back and Views/front: stock, batches, adjust, transfer; back: FEFO preview
                               STOCK_B_RULES.md (rules + how other modules call StockC)

## Run (XAMPP)
1. Copy the folder to htdocs/pharmalink, start Apache + MySQL.
2. phpMyAdmin -> import database/schema.sql, then database/seed_stock_b.sql (test products, warehouses, batches, stock)
3. http://localhost/pharmalink/ ; DB settings in config.php

## Accounts
- Admin: admin@pharmalink.tn / Admin@1234  (goes to the back office)
- Samples (password User1234): leila@medsupply.tn (supplier), sami@manar.tn (pharmacy), nour@lac2.tn (pending pharmacy)

## Rules (see BUSINESS_RULES.md)
- 5 wrong passwords lock the account for 5 minutes; users of a suspended organization cannot log in.
- An organization always keeps at least one active owner.
- Sign up creates USER + ORGANIZATION (pending) + MEMBERSHIP (owner), in one transaction. Nobody can sign up as admin.
- Role and organization come from MEMBERSHIP (JOIN) at login. admin -> back office, others -> front office.
- A user who already has history (audit log, orders...) cannot be deleted: deactivate the account instead.

## Shortage reports (bonus entity of Stock B)
Front office: *Shortages* in the menu (report, edit, delete). Back office: *Shortages* in the sidebar (list, add, edit, resolve/reopen, delete). Rules H1-H7 in `STOCK_B_RULES.md`. `database/seed_stock_b.sql` now also inserts 2 sample reports (import it once, after `schema.sql`).
