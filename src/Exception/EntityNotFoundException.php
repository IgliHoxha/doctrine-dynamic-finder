<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Exception;

/**
 * Thrown when a `findOneBy*` dynamic finder matches no row.
 */
final class EntityNotFoundException extends \RuntimeException implements DynamicFinderException
{
    public static function forMethod(string $entityClass, string $method): self
    {
        return new self(\sprintf(
            'No "%s" entity found for dynamic finder "%s()".',
            $entityClass,
            $method,
        ));
    }
}
