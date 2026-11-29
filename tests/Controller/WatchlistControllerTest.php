<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class WatchlistControllerTest extends WebTestCase
{
    /**
     * @var list<array{class: class-string, id: int}>
     */
    private array $created = [];

    protected function tearDown(): void
    {
        if ([] !== $this->created) {
            $entityManager = self::getContainer()->get(EntityManagerInterface::class);

            foreach (array_reverse($this->created) as $entry) {
                $entity = $entityManager->find($entry['class'], $entry['id']);

                if (null !== $entity) {
                    $entityManager->remove($entity);
                }
            }

            $entityManager->flush();
        }

        $this->created = [];

        self::ensureKernelShutdown();

        parent::tearDown();
    }

    public function testAnonymousIsRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/watchlist');

        self::assertResponseRedirects('/login');
    }

    public function testAuthenticatedUserCanSeeHisWatchlist(): void
    {
        $client = static::createClient();
        $client->loginUser($this->createUser());

        $client->request('GET', '/watchlist');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Ma Watchlist');
    }

    public function testUserCanAddMovieToWatchlist(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $movie = $this->createMovie('Film à ajouter');

        $crawler = $client->request('GET', '/watchlist/ajouter/'.$movie->getId());
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer')->form([
            'watchlist_item[status]' => WatchlistItem::STATUS_TO_WATCH,
            'watchlist_item[priority]' => '4',
            'watchlist_item[note]' => 'À regarder ce week-end',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/watchlist');

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $item = $entityManager
            ->getRepository(WatchlistItem::class)
            ->findOneBy(['user' => $user, 'movie' => $movie]);

        self::assertNotNull($item);
        $this->register($item);
        self::assertSame(WatchlistItem::STATUS_TO_WATCH, $item->getStatus());
        self::assertSame(4, $item->getPriority());
        self::assertSame('À regarder ce week-end', $item->getNote());
    }

    public function testUserCanEditHisOwnItem(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $movie = $this->createMovie('Film à modifier');
        $item = $this->createItem($user, $movie, WatchlistItem::STATUS_TO_WATCH);

        $crawler = $client->request('GET', '/watchlist/'.$item->getId().'/modifier');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Enregistrer')->form([
            'watchlist_item[status]' => WatchlistItem::STATUS_WATCHED,
            'watchlist_item[priority]' => '5',
            'watchlist_item[note]' => 'Vu et approuvé',
        ]);
        $client->submit($form);

        self::assertResponseRedirects('/watchlist');

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        /** @var WatchlistItem $updated */
        $updated = $entityManager->find(WatchlistItem::class, $item->getId());
        self::assertSame(WatchlistItem::STATUS_WATCHED, $updated->getStatus());
        self::assertSame(5, $updated->getPriority());
        self::assertSame('Vu et approuvé', $updated->getNote());
    }

    public function testDeleteRouteRejectsGetMethod(): void
    {
        $client = static::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $movie = $this->createMovie('Film protégé');
        $item = $this->createItem($user, $movie, WatchlistItem::STATUS_TO_WATCH);

        $client->request('GET', '/watchlist/'.$item->getId().'/supprimer');

        self::assertResponseStatusCodeSame(Response::HTTP_METHOD_NOT_ALLOWED);
    }

    public function testUserCannotEditAnotherUsersItem(): void
    {
        $client = static::createClient();
        $intruder = $this->createUser();

        $movie = $this->createMovie('Film privé');
        $item = $this->createItem($this->createUser(), $movie, WatchlistItem::STATUS_TO_WATCH);

        $client->loginUser($intruder);
        $client->request('GET', '/watchlist/'.$item->getId().'/modifier');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUserCannotDeleteAnotherUsersItem(): void
    {
        $client = static::createClient();
        $intruder = $this->createUser();

        $movie = $this->createMovie('Film privé');
        $item = $this->createItem($this->createUser(), $movie, WatchlistItem::STATUS_TO_WATCH);

        $client->loginUser($intruder);
        $client->request('POST', '/watchlist/'.$item->getId().'/supprimer');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    private function createUser(): User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $user = new User();
        $user->setEmail(sprintf('watchlist-%s@cinetech.fr', uniqid()));
        $user->setRoles(['ROLE_USER']);
        $user->setPassword('hashed-password');

        $entityManager->persist($user);
        $entityManager->flush();

        $this->register($user);

        return $user;
    }

    private function createCategory(): Category
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $category = new Category();
        $category->setName(sprintf('Catégorie %s', uniqid()));

        $entityManager->persist($category);
        $entityManager->flush();

        $this->register($category);

        return $category;
    }

    private function createMovie(string $title): Movie
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $movie = new Movie();
        $movie->setTitle($title);
        $movie->setDuration(110);
        $movie->setReleaseDate(new \DateTimeImmutable('2020-05-12'));
        $movie->setCategory($this->createCategory());

        $entityManager->persist($movie);
        $entityManager->flush();

        $this->register($movie);

        return $movie;
    }

    private function createItem(User $user, Movie $movie, string $status): WatchlistItem
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $item = new WatchlistItem();
        $item->setUser($user);
        $item->setMovie($movie);
        $item->setStatus($status);

        $entityManager->persist($item);
        $entityManager->flush();

        $this->register($item);

        return $item;
    }

    private function register(object $entity): void
    {
        \assert(method_exists($entity, 'getId'));

        $this->created[] = [
            'class' => $entity::class,
            'id' => $entity->getId(),
        ];
    }
}
