# PharmaLink - User module: business rules (draft for Follow-up 2)

Entities: USER, ORGANIZATION, MEMBERSHIP (USER 1-N MEMBERSHIP N-1 ORGANIZATION). Role lives in MEMBERSHIP.

## A. Basic rules (validation and constraints)

| # | Rule | Where |
|---|------|-------|
| B1 | Full name 3-100 characters | UserC::validate + JS |
| B2 | Email valid, max 150, unique | UserC::validate (emailExists) + JS |
| B3 | Phone optional: 8-15 digits, optional + | UserC::validate + JS |
| B4 | Password 8+ characters with letters and digits; stored with bcrypt (password_hash) | UserC::validate + JS |
| B5 | Organization name 2-120 characters, city max 100 | OrganizationC::validate + JS |
| B6 | Licence number 3-80 characters (letters, digits, - /), unique | OrganizationC::validate (licenceExists) + JS |
| B7 | Organization type is pharmacy or supplier; the central pharmacy cannot be created, edited or deleted | OrganizationC |
| B8 | Nobody can register as admin: sign-up creates an `owner` membership | register.php |
| B9 | Sign-up creates USER + ORGANIZATION (pending) + MEMBERSHIP in one transaction (all or nothing) | UserC::registerOwner |
| B10 | Only an active admin can open the back office (403 otherwise) | requireAdmin() |
| B11 | An admin cannot delete or deactivate his own account | delete_user / toggle_user / edit_user |
| B12 | A user or organization with history (audit log, orders...) is not deleted: deactivate / suspend instead | foreign keys, friendly message |
| B13 | An organization that still has members cannot be deleted | OrganizationC::deleteOrganization |
| B14 | Every create / update / delete / status change of an organization is written to AUDIT_LOG (who, old value, new value) | OrganizationC |
| B15 | All forms carry a CSRF token; changes are POST only | helpers.php |

## B. Advanced rules (added value)

| # | Rule | Why |
|---|------|-----|
| A1 | **Login lockout**: 5 wrong passwords lock the account for 5 minutes (columns failed_attempts, locked_until). A correct password does not unlock it during the lock. | Slows down password guessing (brute force) |
| A2 | **Suspended organization = no login**: users whose organization is suspended get "Your organization is suspended". Pending organizations can log in but see a warning. | The central pharmacy can really stop a supplier or pharmacy |
| A3 | **Last owner protection**: an organization always keeps at least one active owner (central pharmacy: one active admin). Deleting, deactivating, demoting or moving the last one is refused, also when the user closes his own account. | Prevents orphan organizations nobody can manage |
| A4 | **Approval workflow**: new organizations are `pending` until the central pharmacy approves them. | Only verified pharmacies and suppliers trade |
| A5 | **Owner self-service**: an owner edits his organization name and city, sees his team (JOIN); type, licence and status stay admin-only. | Autonomy without losing control |
| A6 | **Close my account**: any user can deactivate his own account after confirming his password. | Account lifecycle in the front office |

## C. Ideas for later
- Password reset by email token and email verification.
- Licence document check (ORGANIZATION_DOCUMENT) before an organization can be approved.
- Notification to the owner when the organization is approved or suspended (NOTIFICATION).
- Owner invites staff to his own organization (membership pending until accepted).
