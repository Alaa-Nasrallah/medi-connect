# Medi-Connect

Medical records platform for **patients**, **doctors**, **facilities/labs**, and **super admins**.  
Built with PHP 8.1+, MySQL, and Apache (WAMP/LAMP).

This repository is the **production deployment** — core features only. AI assistant, AI imaging, and Lab RAG are **not included**.

## Features

| Role | Capabilities |
|------|----------------|
| **Patient** | Medical records, health readings, medications, appointments, share records, upload documents |
| **Doctor** | Patient records (with permission), visits, notes, upload results |
| **Facility / Lab** | Upload lab & imaging results, manage patients, reports |
| **Super Admin** | Users, facilities, records oversight |

REST API under `api/` for mobile (Flutter) clients.

## Requirements

- PHP **8.1+** with `mysqli`, `curl`, `json`, `mbstring`
- MySQL **8.x** (or MariaDB 10.4+)
- Apache with `mod_rewrite` (optional)
- Composer (dev tools only)

## Quick start (local)

### 1. Clone

```bash
git clone https://github.com/Alaa-Nasrallah/medi-connect.git
cd medi-connect
```

### 2. Environment

```bash
cp .env.example .env
```

Edit `.env` — at minimum set:

- `APP_BASE_URL` — e.g. `http://localhost/medi-connect/`
- `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
- `API_TOKEN_SECRET` — long random string for production

### 3. Database

1. Create database `medi_connect` (utf8mb4)
2. Import **`database/medi_connect.sql`** in phpMyAdmin

See [`database/README.md`](database/README.md) for details and demo logins.

### 4. Web server

Point your document root at this folder (e.g. `C:\wamp64\www\medi-connect`).

Create a writable uploads directory:

```bash
mkdir uploads
```

Lab and imaging files are stored under `uploads/lab_results/` and `uploads/imaging/`.

### 5. Composer (optional — tests only)

```bash
composer install
composer test
```

## Production checklist

- [ ] Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`
- [ ] Use a strong `API_TOKEN_SECRET` (32+ characters)
- [ ] Keep this repo **Private** (database dump contains user data)
- [ ] Do **not** commit `.env` or `uploads/`
- [ ] Configure SMTP if using email verification or password reset

## Project structure

```
medi-connect/
├── patient/          Patient portal
├── doctor/           Doctor portal
├── facility/         Hospital / lab portal
├── super-admin/      Admin portal
├── api/              REST API
├── includes/         Shared PHP (config, auth, mail, ML)
├── database/         SQL dumps
├── assets/           CSS & JS
└── uploads/          User files (not in git)
```

## What's not in this repo

The following are excluded via `.gitignore` (local dev only):

- AI Health Assistant
- AI Imaging Analysis
- Lab RAG Assistant
- Ollama / LM Studio integration

## License

Proprietary — CSC 498 capstone project.

## Deploy on Railway

See **[RAILWAY.md](RAILWAY.md)** for Docker + MySQL setup on Railway (paid after trial).
