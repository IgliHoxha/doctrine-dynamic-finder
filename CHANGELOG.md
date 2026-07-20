# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0]

### Added
- `DynamicFinderTrait` — adds `findBy*` / `findOneBy*` dynamic finders to any
  Doctrine `EntityRepository` (or Symfony `ServiceEntityRepository`).
- `DynamicFinderEntityRepository` — convenience base class that already mixes in the trait.
- `FinderMethodParser` + `ParsedFinderMethod` — a pure, unit-tested parser that turns a
  method name into filter fields and fetch-joined relations.
- `And` field separator, `With` relation separator, with word-boundary-safe matching so
  field names like `brand`, `withdrawal` and `grandTotal` are left intact.
- Dedicated exceptions (`EntityNotFoundException`, `InvalidFinderMethodException`) behind a
  shared `DynamicFinderException` marker interface.
- Full test suite: parser unit tests plus functional tests against in-memory SQLite.
- CI (PHP 8.3 / 8.4), PHPStan level 8 and PHP-CS-Fixer configuration.

_This library originated as a single `__call` method inside a private Doctrine repository and
was extracted, refactored and modernised for PHP 8.3+ / Doctrine ORM 3 as a standalone package._
