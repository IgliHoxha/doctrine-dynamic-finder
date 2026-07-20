# Claude Instructions - Doctrine Dynamic Finder

This is a public, reusable **Composer library**: a Doctrine ORM add-on that gives repositories
dynamic finder methods (`findByStatusAndTypeWithAuthor(...)`). It is consumed by other people's
Symfony / Doctrine apps, so the public API, the README, and backward compatibility matter more
than in an internal app. Treat every exported class name, method name and exception as a contract.

## Formatting Rules

- **NEVER use the em dash character (`—`, Unicode U+2014) anywhere.** This applies to ALL output:
  chat replies, code comments, docblocks, variable names, string literals, commit messages, PR
  descriptions, markdown, YAML comments, shell heredocs, every place text is emitted.
- Use `-` (hyphen), `:` (colon), `(` / `)` (parentheses), or a period-plus-new-sentence instead.
  Rephrase the sentence if none of those fit.
- Also avoid the en dash (`–`, Unicode U+2013) for the same reason.
- This is a hard rule. Re-read any response and any file before finishing and replace `—` with
  `-`, `:`, or a sentence rewrite.

## Git Commits

**VERY IMPORTANT: Claude must NEVER create git commits on its own. A commit happens ONLY when the
user has explicitly approved that specific commit.** By default the user runs `git add` and
`git commit` themselves. This applies even when:

- the user says "go ahead", "do it", "ship it", "save it", or any similar phrase: none of these
  are authorisation to run `git commit`
- the change is small, obvious, or already verified
- the working tree is clean except for Claude's edits

Claude's job ends at writing the change to disk and (optionally) running `git status` / `git diff`
to show what is pending. If a commit is genuinely needed, ask explicitly ("Do you want me to run
`git commit`?") and wait for a direct yes. Same rule for `git push`, `git reset --hard`,
`git rebase`, `git cherry-pick`, branch deletion, tag creation, force-push. Read-only git
operations (`status`, `diff`, `log`, `show`, `branch --list`) are fine.

### No Claude/Anthropic attribution anywhere

**Never attribute Claude or Anthropic as an author, co-author, or contributor.** When the user
asks for a commit message, PR description, or any text that lands in git:

- Do NOT add a `Co-Authored-By: Claude ...` trailer (or any `noreply@anthropic.com` / Claude /
  Anthropic co-author line). This is what makes a "claude" contributor appear on GitHub.
- Do NOT set Claude/Anthropic as the commit author or committer.
- Do NOT add "Generated with Claude", "Co-authored by Claude", or similar tags in commit bodies,
  PR descriptions, code comments, or file headers.

The user is the sole author and contributor of this repository. Keep it that way.

## Execution Environment

Commands run on the **macOS host** (Homebrew PHP 8.4). Composer is not on the PATH as a native
binary here: a `composer.phar` is downloaded on demand, or run `php composer.phar ...`. Do not
rely on the `composer` shell alias (it points at a Docker container that is usually stopped).

The package targets **PHP >= 8.3** but is developed on 8.4. Do not use any 8.4-only syntax
(property hooks, `new` in initializers beyond what 8.3 allows) in `src/`: it must run on 8.3.

### zsh gotchas on this host

- `UID` and `status` are reserved variables: assigning to them fails.
- A glob that matches nothing aborts the whole command.
- `cat -A` is not supported (BSD `cat`): use `cat -e` or `sed -n l`. Prefer `git -C <path>` over
  compound `cd`.

## Tech Stack Versions

| Component        | Version         | Notes                                                        |
| ---------------- | --------------- | ------------------------------------------------------------ |
| PHP              | `>=8.3`         | typed class constants, `readonly` classes; dev host is 8.4   |
| doctrine/orm     | `^3.0`          | ORM 3 removed the built-in magic finders; this library fills the gap |
| PHPUnit          | `^11.5`         | attribute-based tests (`#[Test]`, `#[DataProvider]`)         |
| PHPStan          | `^2.1`          | level 8, config in `phpstan.neon.dist`                       |
| PHP-CS-Fixer     | `^3.68`         | `@Symfony` + `@PSR12`, config in `.php-cs-fixer.dist.php`    |
| symfony/cache    | `^7.0` (dev)    | ORM metadata cache in tests                                  |
| symfony/var-exporter | `^7.0` (dev) | required by ORM 3 lazy proxies in the functional tests       |

### Scripts (composer)

`test` (PHPUnit), `phpstan`, `cs` (dry-run) / `cs-fix` (apply), `check` (cs + phpstan + test).
Run the binaries directly when the alias is unavailable: `./vendor/bin/phpunit`,
`./vendor/bin/phpstan analyse`, `./vendor/bin/php-cs-fixer fix`.

## Project Structure

```
src/
  DynamicFinderTrait.php               the __call implementation; the primary integration point
  DynamicFinderEntityRepository.php    convenience base class that `use`s the trait
  Parser/
    FinderMethodParser.php             pure: method name -> ParsedFinderMethod (NO Doctrine, NO DB)
    ParsedFinderMethod.php             immutable value object (single, fields[], relations[])
  Exception/
    DynamicFinderException.php         marker interface implemented by all library exceptions
    EntityNotFoundException.php        findOneBy* matched no row
    InvalidFinderMethodException.php   too few arguments for the filter fields
tests/
  Parser/FinderMethodParserTest.php    pure unit tests for the grammar
  Functional/
    FunctionalTestCase.php             boots in-memory SQLite EntityManager + schema + fixtures
    DynamicFinderTest.php              finders end to end against real Doctrine
  Fixtures/                            Author, Book, BookRepository (the example integration)
```

Namespace root: `IgliHoxha\DoctrineDynamicFinder\` maps to `src/`;
`IgliHoxha\DoctrineDynamicFinder\Tests\` maps to `tests/`.

## Design Rules (the contract)

- **Keep the parser pure.** `FinderMethodParser` must never touch Doctrine, an EntityManager, or
  the database. It turns a string into a `ParsedFinderMethod` and nothing else. That purity is why
  the grammar can be unit-tested exhaustively without a DB. All query building lives in the trait.
- **The grammar is public API.** `findBy` / `findOneBy` prefixes, `And` (field separator), `With`
  (relation separator). Separators only split when followed by an uppercase letter, so fields like
  `brand`, `withdrawal`, `grandTotal` survive intact. Changing any of this is a breaking change:
  bump the major version and update the README table and CHANGELOG.
- **`findOneBy*` throws `EntityNotFoundException` on no match; `findBy*` returns `[]`.** Do not
  make `findOneBy*` return `null`: callers rely on the throw.
- **Every exception implements `DynamicFinderException`** so consumers can catch the whole library
  with one clause. Any new exception must implement it and expose a named static constructor.
- **Relations are fetch-joined** (`addSelect` + `leftJoin`) to avoid N+1. Fields are filtered with
  bound parameters only: never interpolate a value into DQL.
- **`__call` delegates unknown methods** to a parent `__call` when one exists, otherwise throws
  `\BadMethodCallException`. Do not silently swallow unknown calls.
- Public classes are documented with `@method`, `@extends`, and `@template` tags so consumers keep
  IDE autocompletion and static analysis for the otherwise-magic calls. Keep those annotations in
  sync with the grammar.

## Testing

**Every functionality ships with the kinds of tests that apply. This is a hard rule.** For this
library that means two layers; state in the reply if one genuinely does not apply.

1. **Unit** (`tests/Parser/*`): the parser grammar in isolation, no Doctrine, no DB. Use
   `#[DataProvider]` and cover happy path, single vs multi field, relations, `findOneBy` vs
   `findBy`, the word-boundary-safe field names (`brand`, `withdrawal`, `grandTotal`), and every
   non-finder string that must return `null`.
2. **Functional** (`tests/Functional/*`): the trait end to end against a **real, throwaway
   in-memory SQLite EntityManager** built in `FunctionalTestCase`. Assert real query results,
   multi-field `AND`, the fetch-join eager-loads the association (check the UnitOfWork identity
   map), the `findOneBy*` not-found throw, the too-few-arguments throw, and the unknown-method
   `\BadMethodCallException`.

Before declaring work done, run all three and they must pass:

```
./vendor/bin/phpunit
./vendor/bin/phpstan analyse
./vendor/bin/php-cs-fixer fix --dry-run
```

`composer check` runs all three at once. CI (`.github/workflows/ci.yml`) runs the suite on PHP 8.3
and 8.4 plus a lowest-dependency install, and runs PHPStan + CS-Fixer separately. Do not let a
change land red.

## Code Style

- **PHP-CS-Fixer formatted** (`@Symfony` + `@PSR12`, `declare(strict_types=1)` everywhere). Run
  `./vendor/bin/php-cs-fixer fix` before finishing; the CI style job fails otherwise. Test method
  names stay `snake_case` on purpose (`php_unit_method_casing` is configured for it): keep them
  readable, do not let a sweep camelCase them.
- **PHPStan level 8, clean.** No new `ignoreErrors` without a one-line comment saying why. The two
  existing ignores are the Doctrine reflection-assigned `$id` on the test fixtures and PHPUnit's
  intentionally-redundant assertions (`treatPhpDocTypesAsCertain: false`).
- **`readonly` value objects, typed class constants, constructor promotion.** No 8.4-only syntax in
  `src/` (must run on 8.3).
- Comments earn their place: state the non-obvious **why** in one tight sentence and stop. A
  docblock is 1-3 lines. No multi-paragraph write-ups, no "what this line does".
- Never introduce an em dash (see Formatting Rules).

## Releasing

- Semantic versioning. The grammar and every exported symbol are the public contract: a breaking
  change is a major bump.
- Update `CHANGELOG.md` (Keep a Changelog format) and the README grammar table together with any
  behaviour change.
- `composer.lock` and `vendor/` are gitignored: this is a library, not an app.
- Publishing to Packagist (when set up) is triggered by pushing a git tag; do not tag or push tags
  without explicit approval (see Git Commits).
