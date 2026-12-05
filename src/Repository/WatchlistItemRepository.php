<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\WatchlistItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WatchlistItem>
 */
class WatchlistItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WatchlistItem::class);
    }

    /**
     * Charge la watchlist d'un utilisateur avec les films et leur catégorie
     * dans une seule requête (leftJoin + addSelect) afin d'éviter le N+1.
     *
     * @return list<WatchlistItem>
     */
    public function findByUserFiltered(User $user, ?string $status = null, ?int $categoryId = null): array
    {
        $queryBuilder = $this->createQueryBuilder('item')
            ->addSelect('movie', 'category')
            ->leftJoin('item.movie', 'movie')
            ->leftJoin('movie.category', 'category')
            ->andWhere('item.user = :user')
            ->setParameter('user', $user)
            ->orderBy('item.priority', 'DESC')
            ->addOrderBy('item.addedAt', 'DESC');

        if (null !== $status) {
            $queryBuilder
                ->andWhere('item.status = :status')
                ->setParameter('status', $status);
        }

        if (null !== $categoryId) {
            $queryBuilder
                ->andWhere('category.id = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        return $queryBuilder->getQuery()->getResult();
    }
}
