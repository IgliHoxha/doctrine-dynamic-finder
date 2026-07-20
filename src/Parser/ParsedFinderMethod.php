<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Parser;

/**
 * Immutable, structured representation of a parsed dynamic finder method name.
 *
 * Produced by {@see FinderMethodParser::parse()}.
 */
final readonly class ParsedFinderMethod
{
    /**
     * @param bool         $single    whether the finder should return a single entity (findOneBy*)
     *                                rather than a collection (findBy*)
     * @param list<string> $fields    Entity fields to filter on, in declaration order. Each field
     *                                consumes exactly one positional argument from the call.
     * @param list<string> $relations associations to eagerly fetch-join (SELECT + LEFT JOIN)
     */
    public function __construct(
        public bool $single,
        public array $fields,
        public array $relations,
    ) {
    }

    /**
     * Number of positional arguments the finder expects (one per filter field).
     */
    public function fieldCount(): int
    {
        return \count($this->fields);
    }
}
