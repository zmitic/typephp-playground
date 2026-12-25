# TypePHP playground

[![Psalm](https://github.com/zmitic/typephp-playground/actions/workflows/psalm.yaml/badge.svg)](https://github.com/zmitic/typephp-playground/actions/workflows/psalm.yaml)
[![Type coverage](https://shepherd.dev/github/zmitic/typephp-playground/coverage.svg)](https://shepherd.dev/github/zmitic/typephp-playground)
[![Psalm level](https://shepherd.dev/github/zmitic/typephp-playground/level.svg)](https://shepherd.dev/github/zmitic/typephp-playground)

A playground for trying out [TypePHP](https://typephp.dev/lang/) (`.tphp`) in a Symfony 8.2 app, checked with a very strict [Psalm](https://psalm.dev) setup.
It shows how TypePHP works with Doctrine, forms, Twig, EasyAdmin and other packages.

The app is a small blog, but only as an example: the code is the point, not the blog. Don't use it as a real one.

TypePHP is PHP with generics and precise types, such as `non-empty-string`, written in the code instead of in docblocks. It compiles to plain PHP.

For example, this is a shortened repository in plain PHP:

```php
/** @extends AbstractRepository<Post, PostCriteria> */
final class PostRepository extends AbstractRepository
{
    /** @param QueryBuilder<Post> $qb */
    private function whereSearch(PostCriteria $criteria, QueryBuilder $qb): void
```

And the same in TypePHP:

```php
final class PostRepository extends AbstractRepository<Post, PostCriteria>
{
    private function whereSearch(PostCriteria $criteria, QueryBuilder<Post> $qb): void
```

## Good places to start


- [`src/Repository/AbstractRepository.tphp`](src/Repository/AbstractRepository.tphp): generics, shared by all repositories
- [`src/Form/CommentType.tphp`](src/Form/CommentType.tphp): a typed form
- [`src/Controller/Admin/PostCrudController.tphp`](src/Controller/Admin/PostCrudController.tphp): EasyAdmin with typed fields
- [`src/ValueResolver/RepositoryCriteriaResolver.tphp`](src/ValueResolver/RepositoryCriteriaResolver.tphp): a filter form that fills a typed object
- [`src/Entity/Post.tphp`](src/Entity/Post.tphp): an entity with types such as `non-empty-string` in the code, not in docblocks
- [`src/DTO/BlogStats.tphp`](src/DTO/BlogStats.tphp): values that are only loaded when the template uses them, with [`strictify/lazy`](https://github.com/strictify/lazy)

## What TypePHP needs here

These are the workarounds this project uses to make TypePHP, Symfony and Psalm work together:

- **Services:** Symfony only discovers services in `.php` files, so [`typephp/lang-symfony-bundle`](https://github.com/typephp-php/typephp-lang-symfony-bundle) registers the
  `.tphp` ones. It ignores attributes on abstract classes ([issue](https://github.com/typephp-php/typephp-lang-symfony-bundle/issues/1)), so `#[Lazy]` is on each repository and not on `AbstractRepository`.
- **Psalm:** it can't read `.tphp`, so [`bin/psalm`](bin/psalm) compiles `src/` first and prints errors with the original file and line.
- **Kernel and migrations:** they stay `.php`, because Symfony and Doctrine only load them as such.
- **Editor:** [`patches/typephp-lang-twig-templates.patch`](patches/typephp-lang-twig-templates.patch) makes Ctrl+click work on Twig template names and `@see` paths.
- **Production:** [`bin/build`](bin/build) compiles `src/` to readable PHP in `dist/`, so production runs without TypePHP.

## First start

You need PHP 8.5 with the `intl` and `pdo_pgsql` extensions, Composer, the [Symfony CLI](https://symfony.com/download) and Docker.

```bash
composer install
symfony serve
```

This also starts the database and the Mercure hub in Docker, and builds Tailwind while it runs (see `.symfony.local.yaml`).
Once it's running, fill the database from a second terminal:

```bash
symfony console doctrine:migrations:migrate
symfony console app:load-samples
```

Then open the address that `symfony serve` shows.

<details>
<summary>Without PHP on the computer: run everything in Docker</summary>

```bash
docker compose build --pull
docker compose up --wait
docker compose exec php bin/console doctrine:migrations:migrate
docker compose exec php bin/console app:load-samples
docker compose exec php bin/console tailwind:build --watch
```

Then open https://localhost:8443 and accept the certificate. Pages fail until Tailwind has been built once.
Here Tailwind must run in the container, not on the host: `var/` is not shared between them.

</details>

## The example app

- `/` lists published posts with search, category and sorting. A post page has comments, which other readers see live.
- `/admin` is EasyAdmin, where posts and categories are written. It needs a login: **`admin` / `admin`**. The password is public,
  so don't put this online.
- Posts have a status. A published post has a date; a future date schedules it.

## My choices, not TypePHP's

TypePHP doesn't need any of these. You can use it with a normal Symfony setup, and use these without TypePHP:

- **XML mapping:** entities have no Doctrine code. Their mapping is in [`config/doctrine`](config/doctrine). Attributes work too.
- **Criteria classes:** lists are filtered with an object from [`src/RepositoryCriteria`](src/RepositoryCriteria), not with a custom `findX()` method for each case.
  The same filter then works for a list, a count and a paginated page.
- **Form mapper:** the forms create and update objects with typed functions, so an entity never exists without its required values. See [Forms](#forms).
- **Lazy values:** the controller can pass all sidebar numbers to the template, and each query runs only if the template uses its value.

## Forms

The forms use three options that aren't part of Symfony. They come from [`strictify/form-mapper-bundle`](https://github.com/strictify/form-mapper-bundle):

```php
'factory' => fn(non-empty-string $title, non-empty-string $content, Category $category): Post => new Post($title, $content, $category),
'get_value' => fn(Post $post): non-empty-string => $post->title,
'update_value' => fn(non-empty-string $title, Post $post) => $post->title = $title,
```

- `factory` creates a new object from the submitted values, so an entity never exists without its required ones.
- `get_value` reads the value of a field from the object, and `update_value` writes it back when it changed.

`factory` and `update_value` also read their own signature when the form is submitted. With `int<1, 100> $amount`, submitting `101` is
a form error on that field, without any validation rule, and the function is not called.

These functions are normal calls in the code, so the method can have any name. The status field calls `changeStatus()`, which also takes
care of the publish date. By default, a Symfony form would look for `setStatus()` by the name of the field, and that method would look
unused. Here a search finds the call, and Psalm doesn't report it.

See [`src/Form/CommentType.tphp`](src/Form/CommentType.tphp), and [`src/Controller/Admin/PostCrudController.tphp`](src/Controller/Admin/PostCrudController.tphp) for the same in EasyAdmin.

## Psalm

Psalm runs at its strictest level (1) and reports no errors, including for unused code. There is no baseline and no `@psalm-suppress` in `src/`.

To run it, you need PHP 8.5 and Composer, but no database:

```bash
composer install
make psalm
```

[`psalm.xml`](psalm.xml) also turns on checks that are off by default, even at level 1:

- **Array keys:** reading a key that may not exist is an error (`ensureArrayStringOffsetsExist`, `ensureArrayIntOffsetsExist`).
- **Array contents:** an `array` or `list` without the type of its values is an error (`reportMissingIterableValueType`).
- **`null`:** comparing a value that may be `null` with `<` or `>` is an error (`strictNullableComparison`).
- **No help from comments:** `@var` on local variables is ignored, so types must come from real code (`disableVarParsing`).

The only exceptions in `psalm.xml` are for code that Symfony, Doctrine or Twig uses in a way Psalm can't see.

The stubs in [`stubs/Doctrine`](stubs/Doctrine) make Doctrine's `QueryBuilder` and `Query` generic, so `QueryBuilder<Post>` ends in a `list<Post>`. Psalm reads
them through `psalm.xml`, and the editor reads `QueryBuilder` through [`typephp.php`](typephp.php). Psalm 7 also enables its own Doctrine plugin, where
these classes aren't generic, so `psalm.xml` turns that off with `loadLibraryPlugins="false"` and lists the other plugins by hand.

## PHP and TypePHP in PhpStorm

The same class, [`src/Repository/AbstractRepository.tphp`](src/Repository/AbstractRepository.tphp), as plain PHP on the left and as TypePHP on the right. The PHP version is made by `bin/build`.

![AbstractRepository as PHP and as TypePHP in PhpStorm](docs/phpstorm.png)

This is how `.tphp` can look in PhpStorm. The colours come from a custom colour scheme and a changed grammar in the TypePHP plugin.
Neither is part of this repo, so you will see the plugin's normal colours.

## Settings

- `typephp.php` holds the TypePHP settings. Runtime type checks are off (`'enabled' => false`), so run `make psalm` to catch wrong types.
- Composer applies the patches in `patches/` when dev packages are installed.

The Docker setup is based on [symfony-docker](https://github.com/dunglas/symfony-docker) (FrankenPHP, Caddy, built-in Mercure hub).
