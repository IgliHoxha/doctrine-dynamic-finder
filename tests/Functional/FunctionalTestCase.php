<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Tests\Functional;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures\Author;
use IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures\Book;
use PHPUnit\Framework\TestCase;

/**
 * Boots a throwaway in-memory SQLite EntityManager with a freshly created schema
 * for each test, so the dynamic finders run against a real Doctrine query pipeline.
 */
abstract class FunctionalTestCase extends TestCase
{
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $config = ORMSetup::createAttributeMetadataConfiguration(
            paths: [__DIR__.'/../Fixtures'],
            isDevMode: true,
        );

        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);

        $this->em = new EntityManager($connection, $config);

        $schemaTool = new SchemaTool($this->em);
        $schemaTool->createSchema($this->em->getMetadataFactory()->getAllMetadata());

        $this->seed();
    }

    /**
     * Inserts a small, deterministic dataset shared by the functional tests.
     */
    private function seed(): void
    {
        $orwell = new Author('George Orwell');
        $huxley = new Author('Aldous Huxley');

        $this->em->persist($orwell);
        $this->em->persist($huxley);

        $this->em->persist(new Book('1984', 'published', $orwell));
        $this->em->persist(new Book('Animal Farm', 'published', $orwell));
        $this->em->persist(new Book('Nineteen Eighty-Four (draft)', 'draft', $orwell));
        $this->em->persist(new Book('Brave New World', 'published', $huxley));

        $this->em->flush();
        $this->em->clear();
    }

    protected function bookRepository(): \IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures\BookRepository
    {
        $repository = $this->em->getRepository(Book::class);
        \assert($repository instanceof \IgliHoxha\DoctrineDynamicFinder\Tests\Fixtures\BookRepository);

        return $repository;
    }

    protected function authorNamed(string $name): Author
    {
        $author = $this->em->getRepository(Author::class)->findOneBy(['name' => $name]);
        \assert($author instanceof Author);

        return $author;
    }
}
