<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Tests\Parser;

use IgliHoxha\DoctrineDynamicFinder\Parser\FinderMethodParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FinderMethodParserTest extends TestCase
{
    private FinderMethodParser $parser;

    protected function setUp(): void
    {
        $this->parser = new FinderMethodParser();
    }

    /**
     * @param list<string> $expectedFields
     * @param list<string> $expectedRelations
     */
    #[Test]
    #[DataProvider('validMethodProvider')]
    public function it_parses_valid_finder_methods(
        string $method,
        bool $expectedSingle,
        array $expectedFields,
        array $expectedRelations,
    ): void {
        $parsed = $this->parser->parse($method);

        self::assertNotNull($parsed);
        self::assertSame($expectedSingle, $parsed->single);
        self::assertSame($expectedFields, $parsed->fields);
        self::assertSame($expectedRelations, $parsed->relations);
        self::assertSame(\count($expectedFields), $parsed->fieldCount());
    }

    /**
     * @return iterable<string, array{string, bool, list<string>, list<string>}>
     */
    public static function validMethodProvider(): iterable
    {
        yield 'single field, collection' => ['findByStatus', false, ['status'], []];
        yield 'single field, one result' => ['findOneByEmail', true, ['email'], []];
        yield 'two fields' => ['findByStatusAndType', false, ['status', 'type'], []];
        yield 'three fields' => ['findByStatusAndTypeAndName', false, ['status', 'type', 'name'], []];
        yield 'field + one relation' => ['findOneByIdWithAuthor', true, ['id'], ['author']];
        yield 'field + two relations' => ['findByIdWithAuthorAndComments', false, ['id'], ['author', 'comments']];
        yield 'two fields + relation' => ['findByStatusAndTypeWithAuthor', false, ['status', 'type'], ['author']];
        yield 'multi word field is lcfirst only' => ['findByCreatedAt', false, ['createdAt'], []];
        yield 'field containing lowercase "and" stays intact' => ['findByBrand', false, ['brand'], []];
        yield 'field containing lowercase "with" stays intact' => ['findByWithdrawal', false, ['withdrawal'], []];
        yield 'camel field with embedded and' => ['findByGrandTotal', false, ['grandTotal'], []];
    }

    #[Test]
    #[DataProvider('nonFinderMethodProvider')]
    public function it_returns_null_for_non_finder_methods(string $method): void
    {
        self::assertNull($this->parser->parse($method));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonFinderMethodProvider(): iterable
    {
        yield 'bare findBy' => ['findBy'];
        yield 'bare findOneBy' => ['findOneBy'];
        yield 'unrelated method' => ['save'];
        yield 'getter' => ['getSomething'];
        yield 'lowercase after prefix' => ['findBystatus'];
        yield 'countBy is not supported' => ['countByStatus'];
        yield 'empty string' => [''];
    }
}
