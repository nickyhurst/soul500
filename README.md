# Northern Soul Top 500

The original single HTML table, converted into:

- a **React + Vite** app split into proper components;
- a **MySQL** schema and seed file containing all 500 songs;
- a dependency-free **PHP 8.4** JSON API using PDO prepared statements.

The React table preserves the original behaviour: search, sortable columns,
25 entries per page by default, and pagination. Searching, sorting and
pagination are handled by the API/database rather than in the browser.

## Project structure

```text
.
├── database/
│   └── northern_soul.sql      # MySQL schema + all 500 records
├── api/
│   ├── .env.example           # Database/CORS settings template
│   ├── composer.json          # Declares PHP 8.4 + PDO requirements
│   ├── public/
│   │   ├── .htaccess          # Apache rewrite rules
│   │   └── index.php          # API front controller/router
│   └── src/
│       ├── ApiException.php
│       ├── Config.php
│       ├── Database.php
│       ├── JsonResponse.php
│       ├── SongController.php
│       └── SongRepository.php
├── src/
│   ├── components/
│   │   ├── AppHeader.jsx
│   │   ├── Pagination.jsx
│   │   ├── SongRow.jsx
│   │   ├── SongTable.jsx
│   │   ├── SortableHeader.jsx
│   │   ├── StatusMessage.jsx
│   │   └── TableToolbar.jsx
│   ├── hooks/
│   │   └── useSongs.js
│   ├── services/
│   │   └── songsApi.js
│   ├── utils/
│   │   └── pagination.js
│   ├── App.jsx
│   ├── main.jsx
│   └── styles.css
├── .env.example
├── index.html
├── package.json
└── vite.config.js
```

## 1. Import the MySQL database

Import `database/northern_soul.sql` using phpMyAdmin/MySQL Workbench, or from
the command line:

```bash
mysql -u root -p < database/northern_soul.sql
```

This creates a database named `nickyhur_soul500`, a `songs` table, and inserts
all 500 records.

> If your host has already created a database for you, change the database
> name in the SQL file — or remove its `CREATE DATABASE` and `USE` lines and
> select your existing database before importing.

## 2. Configure and run the PHP 8.4 API

Copy the API environment template and fill in your database details:

```bash
cp api/.env.example api/.env
```

Example `api/.env`:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nickyhur_soul500
DB_USER=root
DB_PASSWORD=your-password
CORS_ALLOWED_ORIGIN=http://localhost:5173
```

The API has no Composer package dependencies, so Composer is optional. If you
use it, `api/composer.json` declares the PHP 8.4 and PDO requirements.

Run it locally with PHP's built-in server:

```bash
php -S 127.0.0.1:8000 -t api/public api/public/index.php
```

Check it is running:

```text
http://127.0.0.1:8000/api/health
http://127.0.0.1:8000/api/songs?page=1&per_page=25
```

### API endpoints

```text
GET /api/health
GET /api/songs?search=motown&page=1&per_page=25&sort=rating&direction=asc
GET /api/songs/{id}
```

`sort` accepts `rating`, `artist`, `title` or `label`.
`direction` accepts `asc` or `desc`.
`per_page` accepts 1–100.

Example response:

```json
{
  "data": [
    {
      "id": 1,
      "rating": 1,
      "artist": "Wilson, Frank",
      "title": "Do I Love You. (Indeed I Do",
      "label": "Soul"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 25,
    "total": 500,
    "total_pages": 20,
    "from": 1,
    "to": 25
  }
}
```

## 3. Run the React app

In a second terminal:

```bash
npm install
npm run dev
```

Open the Vite URL (usually `http://localhost:5173`). During development, Vite
proxies `/api` requests to the PHP server on port 8000.

To build for production:

```bash
npm run build
```

## Deploy to soul500.greenbloodsounds.com

1. Upload the contents of `dist/` to `soul500.greenbloodsounds.com/`, including `api/.htaccess`.
2. Upload the generated `soul500-api/src/` to `soul500-api/src/` beside the subdomain folder in your account home.
3. On first deployment, securely copy `api/.env` to `soul500-api/.env` separately. Preserve it on updates. Use PHP 8.4+ with pdo_mysql.
4. Check `/api/health` and `/api/songs` on the subdomain.

The build adjusts the PHP entry point for these sibling directories.

## Alternative deployment using the original API source

- Point your web server at `api/public` for the API, not at the whole `api`
  folder, so `api/.env` and `api/src` are not publicly accessible.
- On Apache, `api/public/.htaccess` routes API requests to `index.php`.
  Make sure `mod_rewrite` is enabled.
- If the React app and API share a domain, keep `VITE_API_BASE_URL=/api`
  (see `.env.example`).
- If the API is on another domain, set `VITE_API_BASE_URL` before building,
  for example `https://api.example.com/api`, and set
  `CORS_ALLOWED_ORIGIN` in `api/.env` to the React app's exact origin.
- Never commit or publicly expose `api/.env`; it contains your database
  password.

## Upgrade the live chart to personal collections

1. Back up the database. In phpMyAdmin select nickyhur_soul500 and import only database/collections.sql. It adds tables without replacing the chart. Do not re-import northern_soul.sql.
2. Upload soul500-api/src/ to the existing private directory. Preserve the private .env.
3. Upload dist/ contents including api/.htaccess to the subdomain root. Use HTTPS and the same domain for /api. PHP sessions must work and the database user needs SELECT, INSERT, UPDATE and DELETE on the new tables. Exclude /api/* from shared caching.
4. Create a test account and mark a record. Check My collection and Still needed, refresh, then sign out. Register a second account and verify it starts empty. Sign back in as the first user and remove the mark.

Registration is public. Ownership is per chart entry. There is no email recovery. The offline chart-preview.html is an older design preview and does not connect to accounts.
