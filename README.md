# Country Explorer

![CI](https://github.com/tsorguc/web-lab13-countries/actions/workflows/ci.yml/badge.svg)

**Live:** https://web-lab13-countries-production.up.railway.app

A small PHP backend and Bootstrap/jQuery frontend that lets you search countries by name or ISO code and view their region, bordering countries, and public holidays using the public, keyless [Nager.Date API](https://date.nager.at/).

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

- Failed GitHub Actions run URL: [https://github.com/tsorguc/web-lab13-countries/actions/runs/52782702249>](https://github.com/tsorguc/web-lab13-countries/actions/runs/52782702249)
