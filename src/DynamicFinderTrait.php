<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder;

use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\UnexpectedResultException;
use IgliHoxha\DoctrineDynamicFinder\Exception\EntityNotFoundException;
use IgliHoxha\DoctrineDynamicFinder\Exception\InvalidFinderMethodException;
use IgliHoxha\DoctrineDynamicFinder\Parser\FinderMethodParser;
use IgliHoxha\DoctrineDynamicFinder\Parser\ParsedFinderMethod;

/**
 * Adds dynamic ("magic") finder methods to any Doctrine {@see EntityRepository}.
 *
 * Drop this trait into a repository that extends {@see EntityRepository} (or Symfony's
 * `ServiceEntityRepository`) and you immediately gain expressive, IDE-documentable finders:
 *
 *     $repo->findByStatus('active');                      // WHERE status = ?
 *     $repo->findOneByEmail('a@b.c');                     // one result or EntityNotFoundException
 *     $repo->findByStatusAndType('active', 'admin');      // WHERE status = ? AND type = ?
 *     $repo->findOneByIdWithAuthorAndComments($id);       // + LEFT JOIN & fetch author, comments
 *
 * The trait's `__call` takes precedence over any inherited one; unrecognised methods are
 * delegated to the parent's `__call` when present, otherwise a {@see \BadMethodCallException}
 * is raised.
 *
 * @mixin EntityRepository<object>
 */
trait DynamicFinderTrait
{
    private ?FinderMethodParser $dynamicFinderParser = null;

    /**
     * @param list<mixed> $arguments
     *
     * @throws EntityNotFoundException      when a `findOneBy*` finder matches no row
     * @throws InvalidFinderMethodException when too few arguments are supplied for the filter fields
     * @throws \BadMethodCallException      when the method is neither a dynamic finder nor handled by a parent
     */
    public function __call(string $method, array $arguments): mixed
    {
        $parsed = ($this->dynamicFinderParser ??= new FinderMethodParser())->parse($method);

        if (null === $parsed) {
            return $this->delegateUnknownFinder($method, $arguments);
        }

        return $this->executeDynamicFinder($parsed, $method, $arguments);
    }

    /**
     * @param list<mixed> $arguments
     */
    private function executeDynamicFinder(ParsedFinderMethod $parsed, string $method, array $arguments): mixed
    {
        if (\count($arguments) < $parsed->fieldCount()) {
            throw InvalidFinderMethodException::argumentMismatch($method, $parsed->fieldCount(), \count($arguments));
        }

        $queryBuilder = $this->createQueryBuilder('entity');

        foreach ($parsed->fields as $index => $field) {
            $queryBuilder
                ->andWhere(\sprintf('entity.%s = :%s', $field, $field))
                ->setParameter($field, $arguments[$index]);
        }

        foreach ($parsed->relations as $relation) {
            $queryBuilder
                ->addSelect($relation)
                ->leftJoin('entity.'.$relation, $relation);
        }

        $query = $queryBuilder->getQuery();

        if (!$parsed->single) {
            return $query->getResult();
        }

        try {
            return $query->getSingleResult();
        } catch (UnexpectedResultException) {
            throw EntityNotFoundException::forMethod($this->getClassName(), $method);
        }
    }

    /**
     * @param list<mixed> $arguments
     */
    private function delegateUnknownFinder(string $method, array $arguments): mixed
    {
        $parent = get_parent_class($this);

        if (false !== $parent && method_exists($parent, '__call')) {
            /* @phpstan-ignore-next-line Parent may define __call in some Doctrine/ORM setups. */
            return parent::__call($method, $arguments);
        }

        throw new \BadMethodCallException(\sprintf('Undefined method "%s". The dynamic finder trait only handles "findBy*" and "findOneBy*" methods.', $method));
    }
}
