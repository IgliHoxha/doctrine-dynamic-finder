<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder;

use Doctrine\ORM\EntityRepository;

/**
 * Convenience base class for repositories that want dynamic finders without wiring the
 * trait themselves. Extend it instead of {@see EntityRepository}:
 *
 *     /** @extends DynamicFinderEntityRepository<Book> *\/
 *     final class BookRepository extends DynamicFinderEntityRepository
 *     {
 *     }
 *
 * When using Symfony's `ServiceEntityRepository`, prefer {@see DynamicFinderTrait} directly,
 * since that base class already extends {@see EntityRepository}.
 *
 * @template T of object
 *
 * @extends EntityRepository<T>
 */
abstract class DynamicFinderEntityRepository extends EntityRepository
{
    use DynamicFinderTrait;
}
