# Medi-Connect Database

## Presentation (jury / professors)

See **[`PRESENTATION_SLIDES.md`](PRESENTATION_SLIDES.md)** — how to explain the 22 tables as **6 layers** (script, diagrams, Q&A).

## Fresh install (full database)

**`medi_connect.sql`** — latest full export (schema + data). Use this for deployment.

**`medi_connect_full.sql`** — older 22-table dump (alternative).

Import in phpMyAdmin:

1. Create/select database `medi_connect` (utf8mb4)
2. Import `medi_connect.sql`

Physical images stay under `uploads/lab_results/` and `uploads/imaging/`.

## Add demo data only (existing DB)

**`phpmyadmin_all_demo_data.sql`** — one file for phpMyAdmin SQL tab.

Adds doctors, patients, availability, permissions, appointments, visits.

ML fields (`gender`, `age_years`, `height_cm`, `weight_kg`, `cholesterol_level`, `smoke`, `alco`, `active`) are **patient-only** (cardio check). Doctors/admins always have them `NULL`.

### Demo logins

| Role | Email | Password |
|------|--------|----------|
| Patient | `hassan.barakat@gmail.com` | (existing) |
| Patient | `lina.farhat@gmail.com` | `123456` |
| Patient | `youssef.hamieh@gmail.com` | `123456` |
| Doctor | `zahraa.nassrallah@outlook.com` | (existing) |
| Doctor | `karim.haddad@gmail.com` | `123456` |
| Doctor | `rami.fares@gmail.com` | `123456` |

New accounts use password **`123456`**. Existing accounts keep their previous passwords.

## Older SQL files

Moved to `Draft/database/` (not used by the app):

- `001_schema.sql`, `002_seed_dev.sql`, `003_upgrade_existing.sql`, `004_ml_user_fields.sql`
- `medi_connect.sql`, `medi_connect_correct.sql`
- `migrate.php`, `upgrade_legacy.php`
- root legacy dumps

Website tables (22): users, facilities, health_readings, medical_records, lab_results, imaging_results, medications, medication_usage, facility_users, facility_admins, access_permissions, doctor_visits, doctor_patients, doctor_availability, appointments, ai_conversations, ai_chat_history, reports_log, rag_lab_chunks, rag_lab_queries, rag_lab_conversations, rag_lab_messages.
