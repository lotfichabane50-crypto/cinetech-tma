<?php

namespace App\DataFixtures;

use App\Entity\Category;
use App\Entity\Movie;
use App\Entity\Review;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $admin = new User();
        $admin->setEmail('admin@cinetech.fr');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin1234'));
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('user@cinetech.fr');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'user1234'));
        $manager->persist($user);

        $categories = [];

        foreach ([
            'Science-Fiction',
            'Action',
            'Thriller',
            'Comédie',
            'Drame',
        ] as $name) {
            $category = new Category();
            $category->setName($name);

            $manager->persist($category);
            $categories[] = $category;
        }

        $movies = [];

        for ($i = 0; $i < 30; $i++) {
            $movie = new Movie();

            $movie->setTitle(ucfirst($faker->words(3, true)));
            $movie->setSynopsis($faker->paragraphs(2, true));
            $movie->setDuration($faker->numberBetween(80, 180));
            $movie->setReleaseDate(
                \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-10 years', 'now')
                )
            );
            $movie->setPressRating($faker->randomFloat(1, 1, 5));
            $movie->setPoster(null);
            $movie->setCategory($faker->randomElement($categories));

            $manager->persist($movie);
            $movies[] = $movie;
        }

        for ($i = 0; $i < 15; $i++) {
            $review = new Review();

            $review->setMovie($faker->randomElement($movies));
            $review->setUser($faker->randomElement([$admin, $user]));
            $review->setRating($faker->numberBetween(1, 5));
            $review->setComment($faker->sentence(12));
            $review->setCreatedAt(
                \DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween('-1 year', 'now')
                )
            );

            $manager->persist($review);
        }

        $manager->flush();
    }
}
