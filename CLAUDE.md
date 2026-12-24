# Shishupath project rules
Read docs/PLAN.md before planning any phase. Work on one phase only.

## Commands
- Run the site: composer run dev
- All checks before a commit: composer check
- One test: php artisan test --filter=TestName

## Content
- Write original explanations, stories and questions. Never copy or
  closely reword NCTB textbook text or pictures.
- Store content by curriculum year, class, subject, chapter, lesson.
- Interface text is Bangla and lives in lang/bn, never in views.
  English lesson content stays in English.

## Children and privacy
- Children have no login. Only parents and staff have accounts.
- For a child store only: nickname, avatar, class, learning progress.
- No chat, ads, outside analytics or outside tracking scripts.
- Never write personal data to logs.

## Pages
- Public pages use Blade with very little JavaScript. No React.
- Lesson first load stays under 150 KB without audio.
- Design for a 360 px wide phone first. Tap targets at least 48 px.
- No fonts, scripts or images from other websites.

## Code
- Tests run on PostgreSQL, never SQLite.
- Never edit a migration that is already on main. Add a new one.
- Every permission is checked on the server and has a test.
- Never write the domain in code. Use config('app.url').
- Ask before adding any package.
- Never use Filament's spreadsheet import. composer.json ignores one
  openspout advisory (PKSA-fzw3-cjhk-3239) only because we never read
  spreadsheets; remove that ignore once Filament allows openspout 5.17+.

<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
