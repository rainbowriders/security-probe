# rainbowriders/security-probe

Reports a Laravel app's versions and security-relevant configuration to the Rainbow Riders
security scanner once a day, so the scanner can check PHP, Laravel and database versions,
`APP_DEBUG`/`APP_ENV`, session cookie settings and installed Composer packages for known
vulnerabilities.

It also counts the ERROR lines of the last 24 hours in `storage/logs` and sends the five most
frequent messages, so the scanner notices when an update broke something the pages don't show
(a queue job, a cron command, a missing asset).

**Sends no secrets.** Only version numbers, config flags (true/false, environment name),
package names with versions and the log summary. Log messages are cut to 200 characters,
without the context/stack trace, with e-mail addresses and long tokens replaced. No `.env`
values, no keys, no database data. See exactly what is
sent with `php artisan security:probe --dry-run`.

Supports Laravel 7–13 on PHP 7.2.5+.

## Install

```bash
composer require rainbowriders/security-probe
```

Add to `.env` (both values are on the solution page in the scanner):

```
SECURITY_PROBE_URL=https://security.rainbowriders.dk/api/probe
SECURITY_PROBE_TOKEN=...
```

Deploy as usual. If the config is cached, run `php artisan config:cache` after changing `.env`.

That is all: the package registers the `security:probe` command and schedules it daily
between 03:00 and 04:59. It needs the project's normal scheduler cron
(`* * * * * php artisan schedule:run`).

## Check

```bash
php artisan security:probe --dry-run   # show the report, send nothing
php artisan security:probe             # send now; expect "Probe report sent."
php artisan schedule:list              # security:probe should be listed
```

## Options

| `.env` | |
|---|---|
| `SECURITY_PROBE_TIME` | Fixed daily time instead of the automatic one, e.g. `05:30` |
| `SECURITY_PROBE_LOG_MESSAGES=false` | Send only the number of log errors, no message text |
| `SECURITY_PROBE_LOGS=false` | Send nothing about the logs |

Without `SECURITY_PROBE_URL` and `SECURITY_PROBE_TOKEN` the package does nothing.
