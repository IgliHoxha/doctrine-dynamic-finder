# Doctrine Dynamic Finder

[![CI](https://github.com/IgliHoxha/doctrine-dynamic-finder/actions/workflows/ci.yml/badge.svg)](https://github.com/IgliHoxha/doctrine-dynamic-finder/actions/workflows/ci.yml)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.3-777bb4.svg)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

Expressive, boilerplate-free **dynamic finder methods** for Doctrine ORM repositories.

Call methods that don't exist and let the repository build the query for you:

```php
$books = $bookRepository->findByStatus('published');
$book  = $bookRepository->findOneByEmail('george@orwell.io');
$books = $bookRepository->findByStatusAndType('published', 'novel');
$book  = $bookRepository->findOneByIdWithAuthorAndComments($id); // + fetch-joins the relations
```

No query builders to hand-write, no repository methods to maintain: just a naming convention.
Framework-agnostic, with first-class Symfony support.

> This package modernises a pattern that lived as a single `__call` method inside a private
> Doctrine repository, extracting it into a reusable, tested library for **PHP 8.3+** and
> **Doctrine ORM 3**.

---

## Installation

```bash
composer require iglihoxha/doctrine-dynamic-finder
```

Requirements: **PHP ≥ 8.3** and **doctrine/orm ^3.0**.

---

## Usage

### 1. Symfony (`ServiceEntityRepository`)

Mixing the trait into your repository is the whole integration:

```php
use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use IgliHoxha\DoctrineDynamicFinder\DynamicFinderTrait;

/**
 * @extends ServiceEntityRepository<Book>
 *
 * @method Book[] findByStatus(string $status)
 * @method Book   findOneByIsbn(string $isbn)
 * @method Book[] findByStatusAndAuthorWithReviews(string $status, Author $author)
 */
final class BookRepository extends ServiceEntityRepository
{
    use DynamicFinderTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }
}
```

The `@method` annotations are optional but recommended: they give you IDE autocompletion and
keep static analysis (PHPStan/Psalm) happy for the otherwise-magic calls.

> **No Symfony bundle needed.** Integration is a trait, not a container service, so this library
> works in Symfony out of the box: no bundle to register, nothing to configure. A thin companion
> bundle (`iglihoxha/doctrine-dynamic-finder-bundle`) is planned only if framework-level features
> arrive (for example a compiler pass that auto-applies the trait, or app-wide config). It would
> depend on this library, never replace it. Non-Symfony apps keep using the library directly.

### 2. Plain Doctrine ORM

Either use the trait on your own `EntityRepository` subclass, or extend the ready-made base class:

```php
use App\Entity\Book;
use IgliHoxha\DoctrineDynamicFinder\DynamicFinderEntityRepository;

/** @extends DynamicFinderEntityRepository<Book> */
final class BookRepository extends DynamicFinderEntityRepository
{
}
```

Point the entity at the repository as usual:

```php
#[ORM\Entity(repositoryClass: BookRepository::class)]
class Book { /* ... */ }
```

---

## The naming convention

A dynamic finder method name is built from four pieces:

| Piece        | Meaning                                                         |
|--------------|----------------------------------------------------------------|
| `findBy…`    | Returns an **array** of matching entities (possibly empty).     |
| `findOneBy…` | Returns a **single** entity, or throws `EntityNotFoundException`. |
| `And`        | Separates consecutive **filter fields** (combined with `AND`).  |
| `With`       | Starts the list of **relations** to eager-load (fetch-join).    |

Grammar:

```
(findBy | findOneBy) Field (And Field)* (With Relation (And Relation)*)?
```

Each **filter field** consumes one positional argument, in order. **Relations** consume no
arguments; they are `LEFT JOIN`ed and `SELECT`ed so the association is loaded up front
(avoiding the N+1 problem).

### Examples

| Method call                                       | Resulting query (conceptually)                                             |
|---------------------------------------------------|----------------------------------------------------------------------------|
| `findByStatus('published')`                       | `WHERE status = ?`                                                          |
| `findOneByEmail('a@b.c')`                          | `WHERE email = ?` (one result)                                             |
| `findByStatusAndType('published', 'novel')`       | `WHERE status = ? AND type = ?`                                            |
| `findOneByIdWithAuthor($id)`                       | `WHERE id = ?` + `LEFT JOIN … author`                                     |
| `findByAuthorWithBooksAndReviews($author)`        | `WHERE author = ?` + `LEFT JOIN … books` + `LEFT JOIN … reviews`         |

### Word-boundary safety

`And` / `With` are only treated as separators when immediately followed by an uppercase letter.
Field names that merely *contain* those letters are left untouched:

```php
$repo->findByBrand($brand);         // field: brand      (not "br" + "and")
$repo->findByWithdrawal($amount);   // field: withdrawal (not "with" + "drawal")
$repo->findByGrandTotal($total);    // field: grandTotal
```

---

## Error handling

All exceptions implement the `DynamicFinderException` marker interface, so you can catch them together:

```php
use IgliHoxha\DoctrineDynamicFinder\Exception\DynamicFinderException;
use IgliHoxha\DoctrineDynamicFinder\Exception\EntityNotFoundException;
use IgliHoxha\DoctrineDynamicFinder\Exception\InvalidFinderMethodException;

try {
    $book = $repo->findOneByIsbn($isbn);
} catch (EntityNotFoundException $e) {
    // findOneBy* matched no row
} catch (InvalidFinderMethodException $e) {
    // too few arguments were passed for the filter fields
}
```

Unrecognised method names fall through to the parent repository's `__call` when it exists,
otherwise a standard `\BadMethodCallException` is thrown.

---

## How it works

The magic lives in a small, single-responsibility design:

- **`FinderMethodParser`**: a pure parser (no Doctrine, no DB) that turns a method name into a
  `ParsedFinderMethod` value object (`single`, `fields[]`, `relations[]`). Trivial to unit-test.
- **`DynamicFinderTrait`**: implements `__call`, asks the parser for a plan, then builds and runs
  a `QueryBuilder` from it.
- **`DynamicFinderEntityRepository`**: a thin base class that just `use`s the trait.

---

## Development

```bash
composer install
composer test      # PHPUnit (unit + in-memory SQLite functional tests)
composer phpstan   # PHPStan level 8
composer cs        # PHP-CS-Fixer (dry run); use `composer cs-fix` to apply
composer check     # all of the above
```

---

## License

Released under the [MIT License](LICENSE).
