FIRE

```
   )
  ) \
 / ) (
 \(_)/
```
=================

**F**ast
**I**nitialization and
**R**ebuilding of
**E**nvironments.

FIRE is a standardized set of commands to run local [Drupal](https://www.drupal.org/) environments, regardless of which Docker wrapper you use ([Lando](https://lando.dev/) or [DDEV](https://ddev.com/)), and regardless of where the live site is hosted ([Pantheon](https://pantheon.io/), [Acquia](https://www.acquia.com/solutions/drupal-hosting), [Platform.sh](https://platform.sh/) or any server reachable over SSH).  This means that every site that you work on will use the _same_ commands for things like getting a fresh database (`fire get-db`).  This makes it quicker and easier to get new people working on any of your sites.

> **Note:** This is a fork of [fourkitchens/fire](https://github.com/fourkitchens/fire), published on Packagist as [`edwtorba/fire`](https://packagist.org/packages/edwtorba/fire).

# Install

1. Install the `fire` shell helper on your computer (Recommended but optional)\
See [Shell setup](#shell-setup) below.
2. Install the commands package into your project\
`composer require edwtorba/fire --dev`
3. Create your `fire.yml` config file for the project\
`fire init`
4. Edit `fire.yml` and adjust the configuration.
5. Check if fire is working\
If you have installed the shell helper:
```
fire
```
  otherwise:
```
./vendor/bin/fire
```
  It should show you all the available FIRE commands.

6. Edit your project's README.md file and point to our [Project Documentation](./ProjectREADME.md)\
If your project has other requirements to run FIRE commands (e.g. does your project also require Node and NVM?), then be sure to also list those in your project's README.md.

# Shell setup

The `fire` shell helper lets you run `fire` from any folder inside a project instead of typing `./vendor/bin/fire`. It looks for the closest `vendor/bin/fire` walking up from the current directory, so it works with any project that has FIRE installed.

It works with bash and zsh on macOS, Linux and WSL. Install it once per computer:

```
curl -fsSL https://raw.githubusercontent.com/edwtorba/fire/3.x/assets/shell/fire.sh >> ~/."$(basename "$SHELL")"rc
```

Then open a new terminal and run `fire` inside any project.

> The original [FIRE Launcher](https://github.com/fourkitchens/fire-launcher) only looks for `vendor/fourkitchens/fire`, so it does not work with this fork. Use the shell helper instead, and remove the launcher if you have it installed (e.g. `sudo rm /usr/local/bin/fire`).

## New computer checklist

1. Install PHP 8.3+, Composer and DDEV or Lando (on macOS: `brew install php composer ddev/ddev/ddev`).
2. Install the shell helper (see above).
3. Clone your project and run `composer install`.
4. Run `fire` from anywhere inside the project.

# Usage

**With the shell helper installed:**

Example:

```
fire build
```

**Without the shell helper installed:**

Example:
```
./vendor/bin/fire build
```

## Available commands:
  - `init`: Triggers a wizard that help you initialize the fire.yml file.

    alias: `i`

  - `env:start`: Starts the local Docker based env (lando, ddev).

    alias: `start`

  - `env:stop`: Stops the local Docker based env (lando, ddev).

    alias: `stop`

  - `env:poweroff`: Stops the local Docker and the proxy based env (lando, ddev).

    alias: `poweroff`

  - `env:switch`: A project can have both environments configured: Lando and DDev, so the "switch" command helps you to "hot swap" between local dev environments (Lando or DDev).

    alias: `env-switch|switch|sw`

  - `local:launch`: Opens the local site in your browser (lando, ddev).

    alias: `launch|open`

    Arguments:

    `path`: (Optional) Path to open, e.g. `admin/content`.

    Options:

    `--login`: Opens a one-time login link for the admin account instead.

    Usage Example:

        fire launch
        fire launch admin/content
        fire launch --login

  - `local:cache-rebuild`: Rebuilds all caches of the local site (`drush cr`).

    alias: `cr|cache-rebuild`

  - `local:uli`: Generates a one-time login link for the local site and opens it in your browser. Logs in as the admin account by default, or as any user by user ID, username or email.

    alias: `uli|login`

    Arguments:

    `user`: (Optional) User ID, username or email.

    Options:

    `--path`: Path to open after logging in, e.g. `--path=admin/content`.

    `--no-browser`: Only print the link, don't open it.

    Usage Example:

        fire uli
        fire uli 5
        fire uli editor
        fire uli jane@example.com --path=admin/content

  - `local:mailpit`: Opens Mailpit (or MailHog), where the emails sent by your local site are captured (lando, ddev).

    alias: `mailpit|mail`

    With Lando, your `.lando.yml` needs a `mailpit` or `mailhog` service.

  - `local:build`: Builds your Drupal Site from the scratch.

    Alias: `local-build, build`

    Options:

      `--no-db-import`: Ignores the database import process (Download & Import).

      `--no-db-download`: Ignores ONLY the DB download, data will be imported from your existing db backup file.

      `-f, --get-files`: Gets the Files from the remote server.

  - `local:build:drush-commands`: Drush Build commands - updb , cr, cim , cr, deploy:hook

      Alias `build-drush`

  - `local:build:js`: Builds Project JS Dependencies (Projects Root).

      Alias: `build-js`

  - `local:build:php`: Builds Project PHP Dependencies.

      Alias: `build-php`

  - `local:theme:build`: Builds the project's theme: installs the npm dependencies (`npm ci`) and runs the script set in `local_theme_build_script`. Uses the theme's `.nvmrc` Node version when nvm is available.

      Alias: `theme-build|tb`

      The old names `build-theme` and `local:build:theme` still work.

  - `local:theme:watch`: Watches the project's theme and rebuilds it on every change, running the script set in `local_theme_watch_script`. Installs the npm dependencies first only if `node_modules` is missing.

      Alias: `theme-watch|tw|watch-theme`

  - `local:configure:export`: Exports sites configuration - none interaction required.

      Alias: `configure-export|configure_export|cex`

  - `local:configure:import`: Imports sites configuration - none interaction required.

      Alias: `configure-import|configure_import|cim`

  - `local:composer`: Composer proxy for local envs.

      Alias: `c, composer`

      Arguments:

        `args`: The composer command you would like to execute.

      Usage Example:

        fire composer install
        fire composer install -- --ignore-platform-reqs
        fire composer update drupal/core -- -W
        fire composer require 'drupal/devel:^5.1'
        fire composer require edwtorba/fire -- --dev

  - `local:drush`: Drush proxy for local envs.

      Alias: `drush`

      Arguments:

      `args`: drush you would like to execute.

 - `local:get-db`: Get the database for local env.

    Alias: `get-db|db-get|getdb|dbget|get_db|db_get|local:db:get|local:get:db`

    Options:

     `--env`: Remote environment to download from, e.g. `--env=dev1`. Defaults to `remote_canonical_env`.

  - `local:get-files`: Downloads the sites files from the remote source (Pantheon, Acquia, Platform.sh).

    Alias: `get-files|files-get|getfiles|filesget|get_files|files_get|pull-files|pull_files|local:file:get|local:get:files`

    Options:

     `--no-download`: Reuse your existing files copy in the reference folder and placing them in the files folder (Pantheon only).

     `--env`: Remote environment to download from, e.g. `--env=dev1`. Defaults to `remote_canonical_env`.

  - `local:import-db`: Import database for local envs.

      Alias: `import-db|db-import|importdb|dbimport|import_db|db_import`

  - `db:san`: Sanitizes user data in the local database.

      Alias: `db-san`

  - `local:lint:php`: Runs and configure Phpcs for you local env.

    Alias: `phpcs`

  - `local:setup`: Setups your project from scratch (lando, ddev), all your data will be destroy and rebuild.

    Alias: `setup`

    Options:

      `--no-db-import`: Ignores the database import process (Download & Import).

      `--no-db-download`: Ignores ONLY the DB download, data will be imported from your existing db backup file.

      `-f, --get-files`: Gets the Files from the remote server.

  - `xdebug:enable`: Configures your local envs Xdebug to work with your prefered Code editor.

    Alias: `xd-en`

  - `vrt:generate-backstop-config`: Creates a basic Backstop.json for you.

    Alias: `vgc`

  - `vrt:init`: Configure your local enviroment from scratch to use VRT testing.

    Alias: `vinit`

  - `vrt:local-env-config`: Alters your local enviroment so you can use backstop.

    Alias: `vlec`

  - `vrt:playwright:init`: Configure Playwright VRT scaffolding using Automated Testing Kit.

    Alias: `vpinit`

  - `vrt:reference`: Takes new reference screeshots from the reference URL.

    Alias: `vref`

  - `vrt:run`: Runs your VRT testing.

    Alias: `vrun`

  - `vrt:testing-setup`: Setups the Testing and reference sites for VRT testing.
    Alias: `vts`

  - `command:add`: This command allow you to create a custom command in your project.

    Alias: `ca, cadd`

  - `command:overwrite`: This command allow you to overwrite the default fire command in your project.

    Alias: `co, coverride`

    There are two types of overwrite:

      **1. Partial:** It first runs the original command and then allows you to add new functionality.

      **2. Full:** It replaces all existing code and allows you to write the command from scratch.

    You can also create a new command, just choice the "Custom" option at the prompt when it ask you for for the command you want to overwrite, then respond to the questions, now a new command should have been created in the custom path, by default only a task is added to cleans the Drupal cache, but from this file, you can add your custom tasks.

  - `platform:uli`: This command allows you to generate a one-time login URL for any environment hosted on Pantheon, Acquia, or Platform.sh.

    Alias: `puli`

## Playwright VRT

FIRE supports Playwright-based visual regression testing as an alternative to the deprecated Backstop workflow.

### Initialize Playwright VRT

Set `ATK_HOME` to the Playwright test root before running the init command:

```
export ATK_HOME=./tests/playwright
fire vrt:playwright:init
```

The init command installs the required Drupal packages, runs the Automated Testing Kit Playwright scaffold, copies FIRE's Playwright templates, installs Node dependencies, installs `@fkbender/playwright-vrt-scripts`, installs Playwright browsers, and adds these npm scripts to `tests/playwright/package.json`:

```
"scripts": {
  "vrt": "playwright-vrt",
  "vrt:local": "playwright-vrt-local",
  "vrt:ci": "playwright-vrt-ci"
}
```

If `NVM_DIR` is set and `tests/playwright/.nvmrc` exists, FIRE sources NVM and runs the npm commands using the Node version defined in `.nvmrc`.

### Environment Settings

During initialization, FIRE asks for:

- Baseline URL
- Baseline Terminus env
- Baseline Terminus site
- Candidate URL, usually the local URL

Those values are written to `tests/playwright/.env`:

```
BASELINE_URL="https://www.aft.org"
CANDIDATE_URL="http://aft-main.lndo.site"
BASELINE_TERMINUS_ENV=live
BASELINE_TERMINUS_SITE=aft-main
```

The `.env` file is added to `tests/playwright/.gitignore` by the init command.

### Run Playwright VRT

After initialization, run Playwright VRT with:

```
fire vrt:run --tool=playwright
```

or from the Playwright test root:

```
cd tests/playwright
npm run vrt
```

`fire vrt:reference --tool=playwright` also runs the Playwright VRT npm script from `tests/playwright`.

### Automatic Tool Detection

`vrt:run` and `vrt:reference` default to `--tool=auto`.

FIRE detects configured tools using these files:

- Backstop: `tests/backstop/backstop.json` or `tests/backstop/backstop-local.json`
- Playwright: `tests/playwright/package.json` or `tests/playwright/playwright.config.js`

If only one tool is configured, FIRE uses it automatically. If both Backstop and Playwright are configured in an interactive shell, FIRE asks which one to run. In non-interactive runs with both configured, FIRE defaults to Playwright.

## Configuration
Into your project root create a file called: `fire.yml` and iside of it speficify your global project settings.

If you need to override some of the global settings latter for a specific env you can create `fire.local.yml` and there override as many variables as you want.

#### Configuration variables:

- `local_environment` : **Optional setting**, the system will automatically detected your local env, currently available: ddev, lando.

- `local_fe_theme_name`: **Optional setting**, the system will try to automatically get your theme, but you can always specify the theme you require to use.

- `local_theme_build_script`: NPM script you are using to build your theme (used by `fire theme-build`).

- `local_theme_watch_script`: NPM script you are using to watch your theme (used by `fire theme-watch`).

- `remote_platform`: Your Sites Remote platform. Currently available: pantheon, acquia, platformsh (`platform` and `upsun` are accepted as aliases), ssh (`custom` is accepted as an alias).

- `remote_files_mount`: **Optional setting, Platform.sh only**. The files mount that `fire get-files` downloads. Default: `web/sites/default/files`.

- `remote_environments`: **Required for the `ssh` platform**. The servers FIRE downloads from, one entry per environment. See [Custom servers over SSH](#custom-servers-over-ssh).

- `remote_sitename`: Remote platform site machine name (on Platform.sh, the project ID).

- `remote_canonical_env`: Remote platform canonical env (The env to pull files and database from).

## Custom servers over SSH

Use `remote_platform: ssh` for sites hosted on your own server (a VPS, a dedicated server) with SSH access. Define one entry per environment, for example a Pantheon-like layout with `live`, `test` and `dev1` to `dev3`:

```yaml
remote_platform: ssh
remote_canonical_env: live
remote_environments:
  live:
    ssh: deploy@203.0.113.10       # user@host, or an alias from ~/.ssh/config
    path: /var/www/mysite/live     # Project root on the server (where composer.json lives)
    url: https://example.com       # Optional: used by `fire platform:uli`
    port: 22                       # Optional
  test:
    ssh: deploy@203.0.113.10
    path: /var/www/mysite/test
  dev1:
    ssh: deploy@203.0.113.10
    path: /var/www/mysite/dev1
  dev2:
    ssh: deploy@203.0.113.10
    path: /var/www/mysite/dev2
  dev3:
    ssh: deploy@203.0.113.10
    path: /var/www/mysite/dev3
```

Optional keys per environment: `drush` (default `vendor/bin/drush`) and `files` (default `web/sites/default/files`), both relative to `path` or absolute. `drush` must be the path to the Drush executable only, without arguments, and `~` is not expanded.

What each command does:

- `fire get-db`: runs `drush sql:dump` on the server and streams the gzipped dump to `reference/site-db.sql.gz`. Only the data of cache, session and lock tables is skipped; watchdog logs are kept, so you can review remote errors locally.
- `fire get-files`: downloads the files with `rsync`. Your local files folder becomes an exact copy of the server's; Drupal's generated folders at the root of the files directory (`css`, `js`, `php`, `styles`) are skipped; uploaded folders with the same name deeper in the tree are still downloaded.
- `fire platform:uli live`: prints a one-time login link for that environment.
- Use `--env` to pull from another environment: `fire get-db --env=dev1`.

**FIRE only reads from your servers, it never changes anything on them.**

Requirements: SSH access with a key (no password prompts), Drush on the server (any Composer-based Drupal site has it) and `rsync` on your computer.

# Development

- Install the FIRE package from the source.
```
composer require edwtorba/fire --dev --prefer-install=source
```

If you already have FIRE installed into your project please first uninstalled it and then try the command up top again.

## Passing Arguments wrapped commands (i.e drush)
When using Fire to run a wrapped command like Drush, you can indeed pass arguments by using a double hyphen (--). This signals that all subsequent parameters should be treated as arguments for the wrapped command. Here's how you can structure it:

`fire drush cex -- -y`

## Dev backgroud

We are using [Robo](https://robo.li/) as Framework to develop this tool.

- Commmands examples: https://github.com/consolidation/robo/blob/4.x/examples/src/Robo/Plugin/Commands/ExampleCommands.php

- Robo as Framework Documentation: https://robo.li/docs/framework.html
