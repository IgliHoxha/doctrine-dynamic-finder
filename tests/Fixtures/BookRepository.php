<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures;

use Doctrine\ORM\EntityRepository;
use IgliHoxha\DoctrineDynamicFinder\DynamicFinderTrait;

/**
 * Demonstrates the primary integration path: a repository that extends Doctrine's
 * EntityRepository and mixes in the trait. The @method annotations give full IDE
 * autocompletion and static-analysis support for the otherwise-magic finders.
 *
 * @extends EntityRepository<Book>
 *
 * @method Book[] findByStatus(string $status)
 * @method Book   findOneByTitle(string $title)
 * @method Book[] findByStatusAndAuthor(string $status, Author $author)
 * @method Book   findOneByTitleWithAuthor(string $title)
 */
final class BookRepository extends EntityRepository
{
    use DynamicFinderTrait;
}
