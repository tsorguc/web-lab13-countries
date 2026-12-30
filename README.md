# Country Explorer

![CI](https://github.com/tsorguc/web-lab13-countries/actions/workflows/ci.yml/badge.svg)

**Live:** https://<your-app>.up.railway.app   <!-- replace with your deployed Railway or Render URL -->

A small PHP backend and Bootstrap/jQuery frontend that lets you search countries and view their capital, region, population, and flag using the public [REST Countries v3.1 API](https://restcountries.com/).

## Run it locally

```bash
composer install
php -S localhost:8000 -t public      # open http://localhost:8000
vendor/bin/phpunit                   # the unit tests
```

## How it is deployed

- GitHub Actions (`.github/workflows/ci.yml`) runs syntax checks and PHPUnit tests on every push to `main` and on every pull request.
- Railway / Render builds the `Dockerfile` and deploys `main` only after the CI checks are green
  (Railway: *Wait for CI* · Render: *Auto-Deploy: After CI Checks Pass*).
- `/api/health.php` shows which commit is live.

## Red run (not deployed)

- Failed GitHub Actions run URL: https://github.com/tsorguc/web-lab13-countries/actions/runs/<FAILED_RUN_ID>
