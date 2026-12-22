# Northern Soul Top 500

A collection tracker for 500 Northern Soul 7-inch singles, built with React, Vite, PHP and MySQL.

## Features

- Browse the chart on desktop or mobile
- Search by artist, song or label and sort by any column
- Create a private collection and mark singles you own
- Track your progress and filter by **My collection** or **Still needed**

## Development

Follow the [setup guide](docs/setup.md) to configure MySQL and PHP. From the project root, start the API.

```bash
php -S 127.0.0.1:8000 -t api/public api/public/index.php
```

In a second terminal, start the React app from the project root.

```bash
npm ci
npm run dev
```

## Build

Run from the project root to generate the public site in `dist/` and the private PHP files in `soul500-api/src/`.

```bash
npm run build
```

Keep `api/.env` outside the web root. See the [deployment guide](docs/setup.md#deployment).
