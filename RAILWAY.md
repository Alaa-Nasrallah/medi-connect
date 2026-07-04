# Deploy Medi-Connect on Railway

PHP + Apache + MySQL via Docker. Connect this repo to Railway and follow the steps below.

## 1. Create project

1. Go to [railway.com](https://railway.com) and sign in with GitHub.
2. **New Project** → **Deploy from GitHub repo** → select `medi-connect`.
3. Railway builds from `Dockerfile` automatically.

## 2. Add MySQL

1. In the project, click **+ New** → **Database** → **MySQL**.
2. Wait until the MySQL service is running.

## 3. Environment variables (web service)

Open the **medi-connect** web service → **Variables** → add:

| Variable | Value |
|----------|--------|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_BASE_URL` | `https://YOUR-RAILWAY-DOMAIN.up.railway.app/` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_USER` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASS` | `${{MySQL.MYSQLPASSWORD}}` |
| `DB_NAME` | `${{MySQL.MYSQLDATABASE}}` |
| `API_TOKEN_SECRET` | long random string (32+ chars) |
| `MAIL_ENABLED` | `false` |
| `MAIL_VERIFICATION_ENABLED` | `false` |

Use **Add Reference** to link MySQL variables, or paste the `${{MySQL.*}}` syntax if your Railway UI supports it.

## 4. Public URL

1. Web service → **Settings** → **Networking** → **Generate Domain**.
2. Copy the URL (e.g. `medi-connect-production.up.railway.app`).
3. Set `APP_BASE_URL` to `https://that-url/` (trailing slash required).

## 5. Uploads volume (required)

1. Web service → **Settings** → **Volumes** → **Add Volume**.
2. Mount path: `/var/www/html/uploads`
3. Size: 1 GB or more.

Without a volume, uploaded files are lost when the container restarts.

## 6. Import database

Railway MySQL starts empty. Import `database/medi_connect.sql`:

**Using Railway CLI:**

```bash
npm i -g @railway/cli
railway login
railway link
railway connect MySQL
```

Then import from another terminal:

```bash
mysql -h HOST -P PORT -u USER -p DATABASE < database/medi_connect.sql
```

Use host/port/user from the MySQL service **Connect** tab, or enable **TCP Proxy** and use a GUI (DBeaver, HeidiSQL).

## 7. Redeploy

Push to GitHub `main` or click **Deploy** in Railway. Check **Deployments** → logs if the build fails.

## Troubleshooting

| Issue | Fix |
|-------|-----|
| 500 / database error | Check `DB_*` variables; confirm SQL import finished |
| CSS broken | Fix `APP_BASE_URL` (https + trailing `/`) |
| Uploads fail | Add volume at `/var/www/html/uploads` |
| Build fails | View deploy logs; ensure `Dockerfile` is on `main` |

## Cost

Railway trial credits expire. Hobby plan is about **$5/month** after that. For a free host, use InfinityFree instead (see README).
