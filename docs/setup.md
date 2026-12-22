# Setup

Install Node.js with npm, MySQL and PHP 8.4 or later with sessions and `pdo_mysql` enabled. Composer is optional.

## Database

**New installation** — Import [northern_soul.sql](../database/northern_soul.sql) first. It creates `nickyhur_soul500` and loads all 500 singles. If your host provides an empty database, select it in phpMyAdmin and remove the `CREATE DATABASE` and `USE` statements from your import copy.

**Existing chart** — Back up the database and skip the first import. Running `northern_soul.sql` again drops the songs table.

Select the chart database and import [collections.sql](../database/collections.sql) to add accounts and collections. The app needs read access to songs and `SELECT`, `INSERT`, `UPDATE` and `DELETE` on the collection tables.

## Local development

1. Copy [api/.env.example](../api/.env.example) to `api/.env` and enter your database connection details.
2. Run the [development commands](../README.md#development). Vite forwards `/api` to PHP on port 8000.
3. Open [localhost:5173](http://localhost:5173) or the URL printed by Vite. Choose **Create account** to start a collection. Registration is public and password recovery is unavailable.

## Deployment

Run [the build](../README.md#build) and keep these directories side by side in your hosting account.

| Local source | Server destination |
| --- | --- |
| Contents of `dist/`, including `api/.htaccess` | `soul500.greenbloodsounds.com/` |
| `soul500-api/src/` | `soul500-api/src/` |
| `api/.env` with production credentials | `soul500-api/.env` |

Upload the private configuration separately on first deployment and preserve it on updates. Serve the chart and API together over HTTPS and exclude `/api/*` from shared caching. The included `.htaccess` selects the current host's LiteSpeed PHP 8.4 handler.

Check [API health](https://soul500.greenbloodsounds.com/api/health) and [song data](https://soul500.greenbloodsounds.com/api/songs). Mark a single, refresh and check **My collection**. Sign in with a second account to verify that collections stay separate.
