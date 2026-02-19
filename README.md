# AMC Ops Control Portal

Internal lightweight operations platform for AMC management, built for cPanel-compatible PHP + MySQL backend with a React (Vite) static frontend.

## Deployment Structure

Deploy inside `public_html/amc-ops/` on hosting, or under `www/amc-ops/` in local WAMP:

```text
public_html/
└── amc-ops/
    ├── index.html
    ├── assets/
    ├── api/
    │   ├── index.php
    │   ├── db.php
    │   ├── routes/
    │   └── services/
```

## Step-by-Step: Local WAMP Deployment

### 1) Install and start WAMP
1. Install WampServer (PHP 8+ build recommended).
2. Start WAMP and ensure icon turns green.
3. Confirm services:
   - Apache: running
   - MySQL: running

### 2) Place project in WAMP web root
1. Copy this repository to:
   - `C:\wamp64\www\amc-ops`
2. Ensure these paths exist:
   - `C:\wamp64\www\amc-ops\api`
   - `C:\wamp64\www\amc-ops\database`
   - `C:\wamp64\www\amc-ops\frontend`

### 3) Create MySQL database and user
1. Open phpMyAdmin from WAMP (`http://localhost/phpmyadmin`).
2. Create database (example): `amc_ops`.
3. Create a MySQL user (or use root for local testing).
4. Grant the user all privileges on `amc_ops`.

### 4) Import schema and seed data
Option A (phpMyAdmin):
1. Select `amc_ops` database.
2. Import `database/001_schema.sql`.
3. Import `database/002_seed.sql`.

Option B (MySQL CLI):
```bash
mysql -u root -p amc_ops < database/001_schema.sql
mysql -u root -p amc_ops < database/002_seed.sql
```

### 5) Configure DB credentials for API
Set environment variables for Apache/WAMP OR use defaults in `api/db.php`.

Recommended values for local WAMP:
- `AMC_DB_HOST=localhost`
- `AMC_DB_NAME=amc_ops`
- `AMC_DB_USER=root`
- `AMC_DB_PASS=` (blank by default in many local WAMP setups)

If using non-default credentials, update your Apache environment or adjust fallback defaults in `api/db.php`.

### 6) Build React frontend (one-time for deployment)
From project root:
```bash
npm install
npm run build
```

Create frontend env before build (`.env`):
```env
VITE_API_URL=/amc-ops/api/index.php
```

Then copy build output into web root so `index.html` and built `assets/` are directly under `C:\wamp64\www\amc-ops\`.

### 7) Verify API routes locally
Open in browser or use curl:
- `http://localhost/amc-ops/api/index.php?route=clients`
- `http://localhost/amc-ops/api/index.php?route=rules`
- `http://localhost/amc-ops/api/index.php?route=dashboard`
- `http://localhost/amc-ops/api/index.php?route=run-risk-check`

### 8) Verify frontend routes locally
Open:
- `http://localhost/amc-ops/`
- `http://localhost/amc-ops/dashboard`
- `http://localhost/amc-ops/clients`
- `http://localhost/amc-ops/rules`
- `http://localhost/amc-ops/decision-trees`

If refreshing deep links gives 404, add Apache rewrite fallback to serve `index.html`.

### 9) Configure local scheduled risk check (Windows Task Scheduler)
cPanel cron is not available locally, so use Task Scheduler:
1. Create Basic Task: “AMC Risk Check Hourly”
2. Trigger: Daily, repeat every 1 hour indefinitely.
3. Action: Start a program.
4. Program/script: `curl`
5. Arguments:
   ```text
   http://localhost/amc-ops/api/index.php?route=run-risk-check
   ```

## cPanel Installation Steps (Production)

1. Create MySQL database and user in cPanel.
2. Import schema file: `database/001_schema.sql`.
3. Import seed file: `database/002_seed.sql`.
4. Configure DB credentials in environment variables (`AMC_DB_HOST`, `AMC_DB_NAME`, `AMC_DB_USER`, `AMC_DB_PASS`) or defaults in `api/db.php`.
5. Upload `api/` folder to `public_html/amc-ops/api/`.
6. Build React app and upload built `index.html` + assets to `public_html/amc-ops/`.
7. Configure cPanel cron:

```cron
0 * * * * curl https://yourdomain.com/amc-ops/api/index.php?route=run-risk-check
```

8. Test endpoint:

```bash
curl "https://yourdomain.com/amc-ops/api/index.php?route=dashboard"
```

## API Endpoints

- `GET route=clients`
- `GET route=clients&id=1`
- `GET route=clients-contacts&id=1`
- `POST route=clients-contacts`
- `GET route=rules`
- `POST route=rules`
- `POST route=scenario`
- `POST route=decision`
- `GET route=risk`
- `GET route=dashboard`
- `GET route=run-risk-check`

## Frontend Environment

Create `.env` for frontend build:

```env
VITE_API_URL=/amc-ops/api/index.php
```

## Notes

- All business logic is in PHP services (`RuleEngine`, `RiskEngine`).
- Frontend is API-only visualization.
- Structure is ready for future Slack/email/AI/SLA extensions.
