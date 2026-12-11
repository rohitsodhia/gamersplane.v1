# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

Gamers' Plane v1 is a tabletop-RPG community site (games, character sheets, forums, PMs, dice and card tools). It is a legacy PHP 8.5 app with no framework, no Composer autoload for app code (only `phpmailer` in `vendor/`), and no test suite or linter. Pages are plain PHP files that `require`/`include` each other, with AngularJS 1.x and jQuery on the front end.

## Commands

Setup: copy `.env.example` to `.env` and fill it in, then add `gamersplane.local` and `api.gamersplane.local` to your hosts file pointing at the docker IP. A default dev user is seeded: `GPTest` / `Test1234`.

- `./docker/up [-d] [-b] [service]`: bring up the environment (`-d` detached, `-b` rebuild).
- `./docker/down [-v]`: bring it down (`-v` removes volumes, including the MySQL data).
- `./docker/logs [-f] [service]`: view logs.
- `./docker/shell <mysql|api|proxy|mongo>`: open a shell in a `gpv1-<service>` container.
- `npx grunt`: compile `styles/**/*.less` to `.css` (`grunt watch` recompiles on change). `.css` files are gitignored build output, so run this after pulling or editing LESS.
- `npx grunt release`: clean, compile compressed, `cssmin`, and `uglify` `javascript/*.js` **in place**. Don't run it on a working tree you plan to commit from.

There are no tests to run. Verify changes in the running docker environment.

## Architecture

**Two PHP hosts, one codebase.** Apache (`docker/apache/vhosts/vhosts.<ENVIRONMENT>.conf`) serves two vhosts that rewrite every non-asset request to a dispatcher:

- `gamersplane.local` runs `dispatch.php` (the website).
- `api.gamersplane.local` runs `api/dispatch.php` (JSON API; endpoint logic lives in `api/*.class.php`). `api/index.php` is a stub.

**Page routing is data-driven.** `dispatch.php` normalizes the URL (numeric segments become `(###)`, system names become `(system)`), then looks up the longest-matching row in the MySQL `dispatch` table. That row supplies the file to include, the title, `loginReq`, the Angular controller, body class, and more. Adding a page therefore means adding a PHP file and a `dispatch` row (see `docker/mysql/*.sql` and `oneRunScripts/`). A missing row or file falls through to the `404/` row. `APP_STATE` (`standard`, `maintenance`, `moving`) short-circuits routing.

**Bootstrap.** `.env` is parsed by hand and loaded with `putenv()` (see `includes/requires.php` and `api/dispatch.php`), so read config with `getenv()`. `includes/connect.php` creates the PDO `$mysql` (UTC session, strict `sql_mode`) and registers it with `DB::conn('mysql')`. Globals such as `$systems`, `$formErrors`, `$loggedIn`, `$mysql`, and `$permissionTypes` are used throughout instead of dependency injection.

**Code layout.**

- `includes/`: shared classes (`User`, `Systems`, `FormErrors`) and per-section helpers. `includes/<section>/_section.php` is auto-included by `dispatch.php` for that top-level URL segment.
- Feature directories (`characters/`, `games/`, `forums/`, `pms/`, `ucp/`, `tools/`, and so on) hold the page templates, with `ajax/` and `process/` subfolders for XHR and form handlers.
- `characters/<system>/` has `edit.php` and `sheet.php` per RPG system (dnd5, starwarsffg, pathfinder, and others). New systems are registered in the `systems` table and need a directory like these.
- `javascript/<feature>/` and `angular/{directives,templates}` hold the front-end code. `javascript/js.php` serves it. Third-party libraries are checked in as minified files.
- `oneRunScripts/`: one-off migration and data-fix scripts (including the retired Mongo-to-MySQL migration). Treat these as history, not live code.

**Docker services:** `proxy` (Apache), `api` (php-fpm, mounts the repo at `/var/www`), `mysql` (dev only; schema and seed data are `docker/mysql/1-gp_tables.sql` and `2-gp_data.sql`, loaded at first init). Compose files are `compose.yml`, `compose.dev.yml`, and `compose.prod.yml`, selected by `ENVIRONMENT`.

## Repo quirks

- The repo root has many stray notes, scratch files, and logs (`test*.php`, `*.txt`, `email-stats-*.txt`, `Archive2.zip`). They aren't application code.
- `.env` holds real secrets and is local only. Edit `.env.example` when adding a variable.

# Code formatting

- For readability, put spaces around operators in any language: assignment (`a = 1`, not `a=1`), concatenation (`'a' . $b`), comparison, arithmetic, and ternary `?` and `:` (`$x ? 'a' : 'b'`). Apply this to new and edited lines; don't reformat untouched code.
- Exceptions are where the syntax forbids or conventionally omits spaces, such as named arguments or default parameter values in languages whose style guide says so, and CSS or HTML attributes.
