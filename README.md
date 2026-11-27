# PharmaLink - course structure version (front office + back office)

Same features as the original PharmaLink zip, rewritten like the course (chapters 4-7), plus full USER management.

    config.php                 class config -> getConnexion() (PDO singleton, try/catch)
    helpers.php                session hardening, CSRF, flash messages, access guards
    Models/                    User, Organization, Membership (private attributes + getters/setters, no SQL)
    Controllers/UserC.php      CRUD + JOINs + login + register owner (transaction)
    Controllers/OrganizationC.php   list / approve / suspend (+ AUDIT_LOG) / counters
    Views/front/               login, register, dashboard (My space), profile, logout
    Views/back/                dashboard, users (list/search/filter), add_user, edit_user, delete_user,
                               toggle_user, organizations, set_status        (role "admin" only)
    database/schema.sql        27 tables + central pharmacy + admin + sample data

## Run (XAMPP)
1. Copy the folder to htdocs/pharmalink, start Apache + MySQL.
2. phpMyAdmin -> import database/schema.sql
3. http://localhost/pharmalink/ ; DB settings in config.php

## Accounts
- Admin: admin@pharmalink.tn / Admin@1234  (goes to the back office)
- Samples (password User1234): leila@medsupply.tn (supplier), sami@manar.tn (pharmacy), nour@lac2.tn (pending pharmacy)

## Rules
- Sign up creates USER + ORGANIZATION (pending) + MEMBERSHIP (owner), in one transaction. Nobody can sign up as admin.
- Role and organization come from MEMBERSHIP (JOIN) at login. admin -> back office, others -> front office.
- A user who already has history (audit log, orders...) cannot be deleted: deactivate the account instead.
