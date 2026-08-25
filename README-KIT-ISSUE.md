# Kit Issue Component — Integration Guide

This adds a new "Kit Issue" module to the Issue Voucher System, for issuing
computer hand toolkits (screwdrivers, cable testers, crimping tools, etc.)
to people within the organisation.

## What's included

```
database/kit_issues_migration.sql   → new table: kit_issues
modules/kit-issues/create.php       → issue a new toolkit
modules/kit-issues/list.php         → view/search/filter all kit issues
modules/kit-issues/view.php         → view a single kit issue sheet + audit trail
modules/kit-issues/return.php       → process a toolkit return
includes/functions.php              → UPDATED - adds generateKitIssueNumber() and getKitIssueById()
includes/header.php                 → UPDATED - adds "Kit Issue" nav dropdown
```

## Fields captured (per your request)

- **Kit Issue Sheet No** — auto-generated, e.g. `KIT2026-04821` (unique, checked against the DB)
- **Date Issued**
- **Issued By** — automatically the logged-in user (same convention as the existing Vouchers module)
- **Received By (Name)** — free-text name, since toolkit recipients may not be system users
- **Toolkit Description**
- **Quantity**
- **Issuing Unit/Office** and **Receiving Unit/Office** — dropdowns backed by the existing `locations` table
- **Status/Condition** — New, Old, Repairable, Good, Damaged (this is the "status" you described)

I also added a second, separate **issued/returned** lifecycle status plus a
Return workflow (`return.php`), matching how the existing Vouchers module
tracks assets going out and coming back — this way you can see at a glance
which toolkits are still out with staff. If you don't need this, it's easy
to strip out, but it fits the existing app's pattern.

## Steps to integrate

1. **Copy files into your project**, preserving folder structure:
   - `database/kit_issues_migration.sql` → anywhere convenient (not served by the app)
   - `modules/kit-issues/*.php` → `C:\xampp\htdocs\issue-voucher-system\modules\kit-issues\`
   - `includes/functions.php` → overwrite the existing one (or manually merge the two new functions)
   - `includes/header.php` → overwrite the existing one (or manually add the new `<li>` dropdown block)

2. **Run the migration** against your `issue_voucher_system` database:
   - Easiest: open phpMyAdmin (`http://localhost/phpmyadmin`), select the
     `issue_voucher_system` database, go to the **SQL** tab, paste the
     contents of `kit_issues_migration.sql`, and run it.
   - Or from the VS Code terminal:
     ```
     C:\xampp\mysql\bin\mysql.exe -u root -p issue_voucher_system < database\kit_issues_migration.sql
     ```

3. **Restart nothing** — PHP/Apache pick up the new files automatically.
   Just browse to `http://localhost/issue-voucher-system/modules/kit-issues/create.php`
   or use the new "Kit Issue" menu in the navbar.

4. **Commit and push**, e.g.:
   ```
   git add .
   git commit -m "Add Kit Issue component for toolkit issuing/tracking"
   git push
   ```

## Notes / assumptions made

- `kit_issues.issued_by`, `from_office`, and `to_office` are foreign keys
  into your existing `users` and `locations` tables, so no new lookup
  tables were created.
- `received_by_name` is a plain text field rather than a dropdown of
  registered users, since your description said "the name of the person
  received it" and toolkit recipients (technicians, field staff) may not
  all have system logins.
- Audit logging uses the existing `audit_log` table and `logActivity()`
  helper, so kit issues show up the same way asset/voucher activity does.
