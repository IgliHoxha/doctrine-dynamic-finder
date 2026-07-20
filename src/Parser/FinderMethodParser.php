<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Parser;

/**
 * Parses a dynamic finder method name into a structured {@see ParsedFinderMethod}.
 *
 * The parser is pure: it has no knowledge of Doctrine, entities or the database,
 * which makes the grammar trivial to unit-test in isolation.
 *
 * Grammar (PascalCase segments):
 *
 *     (findBy | findOneBy) Field ("And" Field)* ("With" Relation ("And" Relation)*)?
 *
 * - `findBy*`    returns a collection.
 * - `findOneBy*` returns a single entity.
 * - `And`  separates consecutive filter fields (and consecutive relations).
 * - `With`  marks the start of the eager-loaded relations section; everything after
 *           it is treated as an association to fetch-join.
 *
 * Separators are only recognised when immediately followed by an uppercase letter,
 * so field names that merely *contain* the letters "and"/"with" (e.g. `Brand`,
 * `Withdrawal`, `grandTotal`) are left intact.
 *
 * Examples:
 *
 *     findByStatus                      => single=false, fields=[status],       relations=[]
 *     findOneByEmail                    => single=true,  fields=[email],        relations=[]
 *     findByStatusAndType               => single=false, fields=[status, type], relations=[]
 *     findOneByIdWithAuthorAndComments  => single=true,  fields=[id],           relations=[author, comments]
 */
final class FinderMethodParser
{
    private const string FIND_ONE_BY_PREFIX = 'findOneBy';
    private const string FIND_BY_PREFIX = 'findBy';

    private const string FIELD_SEPARATOR = 'And';
    private const string RELATION_SEPARATOR = 'With';

    /**
     * Matches a supported finder prefix followed by at least one PascalCase segment.
     * `findOneBy` is listed first so it wins over `findBy` for `findOneBy*` names.
     */
    private const string METHOD_PATTERN = '/^('.self::FIND_ONE_BY_PREFIX.'|'.self::FIND_BY_PREFIX.')([A-Z]\w*)$/';

    /**
     * Splits the segment list on `And`/`With` while keeping the separator tokens,
     * but only when the separator is followed by the start of a new PascalCase word.
     */
    private const string SEGMENT_PATTERN = '/('.self::FIELD_SEPARATOR.'(?=[A-Z])|'.self::RELATION_SEPARATOR.'(?=[A-Z]))/';

    /**
     * @return ParsedFinderMethod|null null when $method is not a dynamic finder this parser handles
     */
    public function parse(string $method): ?ParsedFinderMethod
    {
        if (1 !== preg_match(self::METHOD_PATTERN, $method, $matches)) {
            return null;
        }

        $single = self::FIND_ONE_BY_PREFIX === $matches[1];

        $tokens = preg_split(
            self::SEGMENT_PATTERN,
            $matches[2],
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        // preg_split only returns false on a malformed pattern, which cannot happen for our
        // compile-time constant; the guard keeps the type checker (and the future) honest.
        if (false === $tokens) {
            return new ParsedFinderMethod($single, [], []);
        }

        $fields = [];
        $relations = [];
        $inRelations = false;

        foreach ($tokens as $token) {
            if (self::RELATION_SEPARATOR === $token) {
                $inRelations = true;

                continue;
            }

            if (self::FIELD_SEPARATOR === $token) {
                continue;
            }

            if ($inRelations) {
                $relations[] = lcfirst($token);
            } else {
                $fields[] = lcfirst($token);
            }
        }

        return new ParsedFinderMethod($single, $fields, $relations);
    }
}
