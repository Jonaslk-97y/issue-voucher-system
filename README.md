# Issue Voucher System

A web app for tracking IT equipment and toolkits issued to staff in Namibia.
It records who issued what, to whom, where it moved, its condition, and
when it came back.

## Features

- **Assets**: register computers, laptops, printers and other equipment
- **Issue vouchers**: issue an asset to a staff member, with a three-copy
  voucher (original, office copy, receiver copy), and process its return
- **Kit issues**: issue and return hand toolkits; see
  [README-KIT-ISSUE.md](README-KIT-ISSUE.md)
- **Reports and dashboard**: activity by date, asset type, location and user
- **User accounts**: administrators create and manage staff logins
- **Audit log**: every action is recorded

## Requirements

- [XAMPP](https://www.apachefriends.org/) (Apache, PHP 8+, MySQL/MariaDB)

## Installation

1. Copy the project to `C:\xampp\htdocs\issue-voucher-system`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Create the database: open http://localhost/phpmyadmin, go to the
   **SQL** tab, paste the contents of [database/schema.sql](database/schema.sql)
   and click **Go**.
4. Open http://localhost/issue-voucher-system and sign in with one of the
   demo logins below.

Database settings are in [config/database.php](config/database.php). The
defaults match a standard XAMPP install (user `root`, no password).

## Demo logins

`database/schema.sql` creates these accounts on a new install:

| Role          | Username | Password   | What they can do |
|---------------|----------|------------|------------------|
| Administrator | `admin`  | `admin123` | Everything, including creating and managing user accounts (**Users** menu) |
| Staff         | `staff`  | `staff123` | Vouchers, assets, kit issues, reports and the dashboard. Cannot manage users |

These are the only two roles in the system.

> **Security warning:** these passwords are published here, so anyone can
> read them. They are for testing only. Before using the system for real
> work:
> 1. Sign in as `admin` and change its password (click your name at the top
>    right, then **Change Password**).
> 2. Go to **Users → Manage Users** and deactivate the `staff` demo
>    account, or reset its password.

## Adding users

Sign in as an administrator and open **Users → Add User**. Enter the
person's name, username, role and a temporary password, then send them
their login. They should change the password after first signing in.

Accounts are deactivated rather than deleted, so voucher history is
kept. A deactivated user is signed out immediately and cannot log in.

## Upgrading an existing database

If your database was created before the Kit Issue module was added, run
[database/kit_issues_migration.sql](database/kit_issues_migration.sql) to
add the `kit_issues` table.

You can also run `database/schema.sql` on an existing database. It
creates any missing tables and adds the demo accounts and example
locations if they are not already there. Existing tables and data are
not changed.
