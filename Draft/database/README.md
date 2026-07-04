# Medi-Connect Database

## Quick setup (fresh install)

1. Start WAMP / MySQL.
2. Create the database:

```sql
CREATE DATABASE IF NOT EXISTS medi_connect
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

3. Copy environment config:

```bash
copy ..\.env.example ..\.env
```

4. Run migrations:

```bash
cd C:\wamp64\www\medi-connect
php database\migrate.php
```

This applies, in order:

| File | Purpose |
|------|---------|
| `001_schema.sql` | All tables (users, records, appointments, AI, RAG, doctor availability, etc.) |
| `002_seed_dev.sql` | Dev test accounts (password: `123456`) |

## Dev test accounts

| Role | Email | Password |
|------|-------|----------|
| Patient | hassan.barakat@gmail.com | 123456 |
| Doctor | ali.mortada@gmail.com | 123456 |
| Facility admin | Bahman@gmail.com | 123456 |
| Super admin | mediconnect2026@gmail.com | 123456 |

## Legacy files

Older ad-hoc scripts (`database.sql`, `mediconnectproject.sql`) are kept for reference only.
Use **`database/migrate.php`** for new environments.

For an **existing** database created from older SQL files, also run:

```bash
php database\upgrade_legacy.php
```

## Schema version tracking

Applied migrations are recorded in `schema_migrations.version`.
