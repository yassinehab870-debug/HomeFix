# HomeFix

Home-repair marketplace (MIU Software Engineering, Fall 2025). Customers post repair
requests, verified technicians send offers, customers accept one, and admins moderate.
Custom MVC in plain PHP 8 (no framework) on XAMPP.

## Requirements

- XAMPP with PHP 8.0+ and MariaDB 10.4+ (or MySQL 8.0+)
- Apache `mod_rewrite` enabled and `AllowOverride All` (XAMPP default)

## Setup

1. Put the project in `C:\xampp\htdocs\HomeFix` and start Apache and MySQL.
2. Install the autoloader and test tools:

   ```powershell
   C:\xampp\php\php.exe composer.phar install
   ```

3. Optional: copy `.env.example` to `.env` if your database is not the XAMPP default
   (`root`, no password, `homefix_db`).
4. Create or upgrade the database. On a database with real data, back it up first:

   ```powershell
   C:\xampp\mysql\bin\mysqldump.exe -u root homefix_db > storage\backups\homefix_db.sql
   ```

   ```powershell
   C:\xampp\php\php.exe database\install.php --seed
   ```

   Leave out `--seed` to skip the demo data. The installer never drops or empties a table,
   and it is safe to run again.
5. Open <http://localhost/HomeFix/>.

## Database files

| File | What it does |
|---|---|
| `database/schema.sql` | All Phase 2 tables. The single source of truth for the schema. |
| `database/migrations/001_phase1_to_phase2.sql` | Copies Phase 1 `admins`, `customers` and `technicians` into `users` and the profile tables. Passwords are kept, so Phase 1 accounts still log in. The old tables are not changed. |
| `database/migrations/002_reference_data.sql` | The dynamic menu tree, and a default admin if none exists. |
| `database/seed.sql` | Demo accounts, requests in every status, offers, reviews, notifications and audit entries. |
| `sql/setup.sql` | Phase 1 script, kept for the record. Do not use it. |

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@homefix.com` | `Admin@1234` |
| Customer | `sara.ahmed@example.com` | `Demo@1234` |
| Customer | `omar.youssef@example.com` | `Demo@1234` |
| Customer | `mona.khalil@example.com` | `Demo@1234` |
| Customer (suspended) | `khaled.nabil@example.com` | `Demo@1234` |
| Technician, Plumbing | `ahmed.hassan@example.com` | `Demo@1234` |
| Technician, Plumbing | `youssef.nabil@example.com` | `Demo@1234` |
| Technician, Electrical | `mahmoud.elsayed@example.com` | `Demo@1234` |
| Technician, HVAC | `tarek.mansour@example.com` | `Demo@1234` |
| Technician, Carpentry | `hossam.ibrahim@example.com` | `Demo@1234` |
| Technician, Painting | `ali.hassan@example.com` | `Demo@1234` |
| Technician, awaiting verification | `karim.adel@example.com` | `Demo@1234` |
| Technician (suspended) | `sameh.fouad@example.com` | `Demo@1234` |

Change the admin password after installing anywhere other than your own machine.

## Tests

```powershell
C:\xampp\php\php.exe composer.phar test
```

The integration tests create and then drop a temporary `homefix_phpunit_*` database.
They are skipped when MySQL is not running.
