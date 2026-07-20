<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Exception;

/**
 * Thrown when a dynamic finder is called with fewer arguments than it has filter fields.
 */
final class InvalidFinderMethodException extends \InvalidArgumentException implements DynamicFinderException
{
    public static function argumentMismatch(string $method, int $expected, int $actual): self
    {
        return new self(\sprintf(
            'Dynamic finder "%s()" expects at least %d argument(s) for its filter field(s), %d given.',
            $method,
            $expected,
            $actual,
        ));
    }
}
