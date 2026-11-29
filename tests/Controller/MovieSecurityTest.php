<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class MovieSecurityTest extends WebTestCase
{
    private ?int $createdMovieId = null;
    private ?int $createdCategoryId = null;
    private ?int $createdUserId = null;

    protected function tearDown(): void
    {
        if (
            null !== $this->createdMovieId
            || null !== $this->createdCategoryId
            || null !== $this->createdUserId
        ) {
            $entityManager = self::getContainer()->get(EntityManagerInterface::class);

            if (
                null !== $this->createdMovieId
                && null !== $movie = $entityManager->find(Movie::class, $this->createdMovieId)
            ) {
                $entityManager->remove($movie);
            }

            if (
                null !== $this->createdCategoryId
                && null !== $category = $entityManager->find(Category::class, $this->createdCategoryId)
            ) {
                $entityManager->remove($category);
            }

            if (
                null !== $this->createdUserId
                && null !== $user = $entityManager->find(User::class, $this->createdUserId)
            ) {
                $entityManager->remove($user);
            }

            $entityManager->flush();
        }

        $this->createdMovieId = null;
        $this->createdCategoryId = null;
        $this->createdUserId = null;

        self::ensureKernelShutdown();

        parent::tearDown();
    }

    public function testRoleUserIsForbiddenFromAddingMovie(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createRoleUser());

        $client->request('GET', '/catalogue/nouveau');

        self::assertResponseStatusCodeSame(403);
    }

    public function testRoleUserIsForbiddenFromDeletingMovie(): void
    {
        $client = static::createClient();

        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $category = new Category();
        $category->setName('TNR — Sécurité');

        $movie = new Movie();
        $movie->setTitle('TNR — Film protégé');
        $movie->setDuration(95);
        $movie->setReleaseDate(new \DateTimeImmutable('2021-01-01'));
        $movie->setCategory($category);

        $entityManager->persist($category);
        $entityManager->persist($movie);
        $entityManager->flush();

        $this->createdCategoryId = $category->getId();
        $this->createdMovieId = $movie->getId();

        $client->loginUser($this->createRoleUser());

        $client->request('POST', '/catalogue/'.$this->createdMovieId.'/supprimer');

        self::assertResponseStatusCodeSame(403);
    }

    private function createRoleUser(): User
    {
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $user = new User();
        $user->setEmail(sprintf('role-user-%s@cinetech.fr', uniqid()));
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('hashed-password');

        $entityManager->persist($user);
        $entityManager->flush();

        $this->createdUserId = $user->getId();

        return $user;
    }
}
