<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Tests\Functional;

use IgliHoxha\DoctrineDynamicFinder\Exception\DynamicFinderException;
use IgliHoxha\DoctrineDynamicFinder\Exception\EntityNotFoundException;
use IgliHoxha\DoctrineDynamicFinder\Exception\InvalidFinderMethodException;
use IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures\Book;
use PHPUnit\Framework\Attributes\Test;

final class DynamicFinderTest extends FunctionalTestCase
{
    #[Test]
    public function find_by_single_field_returns_all_matches(): void
    {
        $books = $this->bookRepository()->findByStatus('published');

        self::assertCount(3, $books);
        self::assertContainsOnlyInstancesOf(Book::class, $books);
    }

    #[Test]
    public function find_by_single_field_returns_empty_array_when_nothing_matches(): void
    {
        self::assertSame([], $this->bookRepository()->findByStatus('archived'));
    }

    #[Test]
    public function find_one_by_returns_a_single_entity(): void
    {
        $book = $this->bookRepository()->findOneByTitle('1984');

        self::assertInstanceOf(Book::class, $book);
        self::assertSame('1984', $book->getTitle());
    }

    #[Test]
    public function find_one_by_throws_when_no_match(): void
    {
        $this->expectException(EntityNotFoundException::class);
        $this->expectExceptionMessageMatches('/No ".*Book" entity found for dynamic finder "findOneByTitle\(\)"/');

        $this->bookRepository()->findOneByTitle('Does Not Exist');
    }

    #[Test]
    public function find_by_multiple_fields_combines_conditions_with_and(): void
    {
        $orwell = $this->authorNamed('George Orwell');

        $books = $this->bookRepository()->findByStatusAndAuthor('published', $orwell);

        self::assertCount(2, $books);
        foreach ($books as $book) {
            self::assertSame('published', $book->getStatus());
            self::assertSame('George Orwell', $book->getAuthor()->getName());
        }
    }

    #[Test]
    public function find_one_by_with_relation_eager_loads_the_association(): void
    {
        $book = $this->bookRepository()->findOneByTitleWithAuthor('Brave New World');

        // The association is fetch-joined, so reading it must not trigger a lazy proxy load.
        $unitOfWork = $this->em->getUnitOfWork();
        self::assertTrue($unitOfWork->isInIdentityMap($book->getAuthor()));
        self::assertSame('Aldous Huxley', $book->getAuthor()->getName());
    }

    #[Test]
    public function too_few_arguments_throws_invalid_finder_exception(): void
    {
        $this->expectException(InvalidFinderMethodException::class);

        /* @phpstan-ignore-next-line Intentionally calling with too few arguments. */
        $this->bookRepository()->findByStatusAndAuthor('published');
    }

    #[Test]
    public function every_library_exception_shares_a_common_marker_interface(): void
    {
        self::assertInstanceOf(DynamicFinderException::class, EntityNotFoundException::forMethod(Book::class, 'findOneByTitle'));
        self::assertInstanceOf(DynamicFinderException::class, InvalidFinderMethodException::argumentMismatch('findByStatus', 1, 0));
    }

    #[Test]
    public function unknown_method_throws_bad_method_call(): void
    {
        $this->expectException(\BadMethodCallException::class);

        /* @phpstan-ignore-next-line Intentionally calling an unsupported method. */
        $this->bookRepository()->doSomethingUnsupported();
    }
}
