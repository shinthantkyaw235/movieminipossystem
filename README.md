# Moving Service POS — Workflow v2 (Admin manages, Driver records expenses)

## Workflow

1. Customer phones Admin.
2. **Admin creates the trip**: Location, From City, To City, Date, Description, Amount. The trip ID (`TRIP-YYYYMMDD-0001`) is automatic. Admin can edit it any time.
3. **Admin picks the car** (Car ID, Car Number, Car Type) from the *Cars* page list, and **the driver**.
4. **Admin presses Approve.** The trip now appears on that driver's phone. After approval, the car/driver assignment is locked against casual changes. A deliberate reassignment requires a reason and explicit confirmation; the full assignment history is retained. The system blocks assigning a car or driver already used by another In Progress trip.
5. **Driver** sees the route + car (no price), plus read-only records of trips previously assigned to them. The driver can only:
   - add an expense: category (toll, food, fuel, car repair, labor, other) + reason + amount;
   - edit / delete only expenses they personally created while the trip is running; all changes are recorded in the audit log;
   - press **ပြီးဆုံးပါပြီ** (done) or **Cancel**.
6. **Admin** can also add expenses to a trip: category (driver, helper, loading/unloading) + reason + amount, and can edit/delete any expense, finish/cancel/re-open any trip.

Removed: income "Confirm" and expense "Approve/Reject" steps.

Statuses: `Pending` (created, no car/driver yet) → `In Progress` (approved & assigned) → `Success` / `Cancelled`.

## Staying logged in

Login no longer uses PHP session files (shared hosting deletes them early) and no longer dies when the browser or app is closed.
A secure 60-day cookie (`SESSION_DAYS` in `config/app.php`) is stored on the device and renewed every time the app is used.
Logging out, or an Admin deactivating / resetting a user's password, still signs that user out.

## Upgrading the EXISTING live site

1. **Export a backup** in phpMyAdmin (Export → Quick → Go).
2. Upload and overwrite the files into `public_html`. Keep your existing `config/database.php` (it is not in this package).
3. If the live database is already on workflow v2, run `database/migration-v3-hardening.sql` in phpMyAdmin. (Only run `migration-v2-workflow.sql` if you have not yet upgraded to v2.)
4. Everyone logs in once more (old sessions are replaced). Open `/admin/login.php` for Admin.
5. Open **Cars** and check the car list (cars used on old trips were added automatically); add the car types.
6. The v3 migration creates `trip_assignment_history` and seeds a baseline assignment record for existing In Progress trips. Back up before running it.

Never import `database/schema.sql` into the live database — it is for new empty databases only.

## New installation only

Create an empty database, import `database/schema.sql`, set `config/database.php`, create the first admin
(`php database/create_admin.php` or temporary `SETUP_KEY` + `/setup.php`, then clear the key and delete `setup.php`).

## Operational safeguards in this build

- An assigned car/driver cannot be silently changed. Reassignment is a separate, reason-required, confirmed action.
- A car or driver already assigned to another In Progress trip cannot be assigned again.
- A car or driver with an active trip cannot be deactivated; a car with an active trip cannot be edited.
- Driver expense edit/delete requires both the current trip assignment and exact `CreatedByID` ownership.
- Driver expense totals and lists are scoped to the individual driver, including after reassignment. Previous drivers retain read-only trip history and cannot act on a reassigned trip.
- Driver expense create/edit/delete actions are written to `auditlog`.
- Assignment and reassignment events are retained in `trip_assignment_history` and shown on Admin trip details.

**Upgrade note:** for an existing v2 installation, apply `database/migration-v3-hardening.sql` after taking a full backup. Do not rerun the v2 migration against a database that is already on v2. Do not deploy the new PHP files before the table exists, because Admin trip details reads assignment history.

## Requirements

PHP 8.2+ with `pdo_mysql` and `mbstring`; MariaDB 10.4+ / MySQL 8+; HTTPS. All table names are lowercase.
