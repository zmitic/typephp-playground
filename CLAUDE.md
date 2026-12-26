# typephp-playground

A small blog for trying out TypePHP (`.tphp`). It's a toy: keep things simple and don't add infrastructure nobody asked for.
PHP 8.5, Symfony 8.2, Doctrine ORM 3 with **XML** mapping in `config/doctrine`, PostgreSQL 17, Twig + Tailwind v4, AssetMapper (no Node),
Mercure, shadcn components. EasyAdmin on `/admin` (`src/Controller/Admin`).
It needs a login: `admin` / `admin`, an in-memory user in `config/packages/security.yaml`. There is no user entity.

`AGENTS.md` comes from Symfony and has useful notes on Symfony 8.2 configuration. Where the two disagree, this file wins.

## Commands
- `symfony serve` starts the containers (database, Mercure hub), the web server and the Tailwind watcher. Stopping it stops the containers.
- `symfony console <cmd>` runs a console command on the host. The containers must be running for anything that needs the database.
- `symfony console app:load-samples` fills an empty blog.
- `make start` runs everything in Docker instead, on https://localhost:8443. `var/` is not shared with the host, so Tailwind
  must then be built with `make sf c=tailwind:build`.
- Checks: `symfony console lint:container`, `lint:twig templates`, `lint:yaml config`, `doctrine:schema:validate`.
- `make psalm` runs Psalm through `tphp check`, because Psalm can't read `.tphp`. Never run `vendor/bin/psalm` directly.
  Some errors are false, so don't change code only to silence Psalm. Never run PHPStan.
- `bin/build` compiles `src/` to readable PHP in `dist/` (ignored by git), so production runs without TypePHP. On a deploy, run it
  before `composer install --no-dev`: `typephp/lang` is a dev package. Development doesn't use `dist/`. Never edit files in it.
- There are no tests. After a change, run the checks and open the affected page.

## TypePHP
- Everything in `src/` is `.tphp`, except `src/Kernel.php` and `src/Migrations`: Symfony and Doctrine only load those as `.php`.
- Types go in the code: `public non-empty-string $title`, `public 'name:asc'|null $sortBy = null`,
  `list<Post>`, `array{minutes: positive-int}`. Don't repeat them in a docblock.
- Runtime type checks are off (`'enabled' => false` in `typephp.php`), so a wrong type doesn't throw. Run `make psalm` to catch it.
- Don't put types on local variables: Psalm ignores them (`disableVarParsing` in `psalm.xml`). For a `mixed` value use `Assert` or a cast.
- Symfony doesn't discover `.tphp` services, so `typephp/lang-symfony-bundle` registers them. `#[Lazy]` on `AbstractRepository`
  covers every repository. Use `config/services.yaml` only for arguments Symfony can't guess and interface aliases.
- After editing `.tphp`, run `vendor/bin/tphp fmt src` (Ctrl+Alt+L in PhpStorm does the same). It writes `fn(`, `(string) $x`, `!$x`
  and `{}` for an empty body. Its options are under `lang.fmt` in `typephp.php`.
- `typephp.php` holds the settings. `TYPEPHP_DISABLE=1` only works as a real environment variable, not in `.env`.
- Don't set `on_violation` to `warn`: Symfony turns the warning into an exception. Use `report`.
- In Docker, FrankenPHP may not reload after a `.tphp` edit. If a change doesn't show up, restart the container.

## PHP
- `declare(strict_types=1);` in `.php` files only: TypePHP adds it to `.tphp`, but `.tphp` still needs `<?php`.
- Classes are `final`, stateless services `final readonly`. `#[\Override]` on overridden methods.
- A class with `__toString()` implements `Stringable`. Example: `src/Entity/Post.tphp`.
- Imports ordered by line length, shortest first; `use function` last, after a blank line. In `.tphp` files `tphp fmt` does this.
- No `elseif`, no nested ternaries, no single-letter names, no loose `==`.
- Counters are `$nrOfThings`. Use `count($x) === 0`, never compare to `[]`.
- Don't nest method calls as arguments; assign the result to a variable first.
- No constants for a value used once.
- Use `StringUtil::toNonEmptyStringOrNull()` instead of `trim()` and `''` checks.
- PHPDoc in `.php` files: `non-empty-string`, `list<T>`, literal unions. Never `@phpstan-*` tags.
- Never `$this->getUser()`. No state in services between requests: Docker runs FrankenPHP in worker mode.

## Doctrine
- An entity has `@see ../../config/doctrine/Post.orm.xml` in the docblock above the class, so PhpStorm can jump to its mapping.
  The path is relative to the entity's folder. It works through `patches/typephp-lang-twig-templates.patch`.
- Filter with criteria and the finders in `AbstractRepository`. No custom `findX()` methods.
- Never raw SQL, `PARTIAL` or scalar hydration. In DQL write `INNER JOIN`, never a bare `JOIN`.
- `createNamedParameter()` inside `expr()`, not `setParameter()`. On collections use `getValues()`, not `toArray()`.
- Migrations are generated with `symfony console doctrine:migrations:diff`, never written by hand. They land in `src/Migrations`.
  Read the generated SQL and point out anything that loses data. One exception: for an index with `flags="fulltext"`, change
  the generated line to `USING GIN (column gin_trgm_ops)`. Example: `src/Migrations/Version20261223190145.php`.

## Templates
- Template names are literals, never concatenated. Variables and array keys are `snake_case`. Comments in `{# #}`.
- A template rendered by a controller starts with `{# @see ../../src/Controller/BlogController.tphp #}`, so PhpStorm can jump to it.
  The path is relative to the template's folder and names only the file: `::method` doesn't work for `.tphp`.
- Use the components in `templates/components` first. Install others with `symfony console ux:install <name> --kit shadcn`.
- Stimulus through `stimulus_controller()` / `stimulus_action()` / `stimulus_target()`, never raw `data-*`.
- Live updates are `<twig:Turbo:Stream:…>` templates published to the Mercure hub. Example: `templates/blog/_comment.stream.html.twig`.

## Working together
- A question ("can we…?", "what if…?") is not a request: answer it and wait. Change code only when asked to.
- Touch only the files the request needs.
- Replies in English, short and plain. Name files as `path:line` from the project root.
