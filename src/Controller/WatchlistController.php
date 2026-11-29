<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Form\WatchlistItemType;
use App\Repository\CategoryRepository;
use App\Repository\WatchlistItemRepository;
use App\Service\WatchlistStatsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/watchlist')]
final class WatchlistController extends AbstractController
{
    #[Route('', name: 'app_watchlist_index', methods: ['GET'])]
    public function index(
        Request $request,
        WatchlistItemRepository $watchlistItemRepository,
        CategoryRepository $categoryRepository,
        WatchlistStatsService $watchlistStatsService,
    ): Response {
        $status = $this->normalizeStatus($request->query->get('status'));
        $categoryId = $this->normalizeCategoryId($request->query->get('category'));

        /** @var User $user */
        $user = $this->getUser();

        return $this->render('watchlist/index.html.twig', [
            'items' => $watchlistItemRepository->findByUserFiltered($user, $status, $categoryId),
            'stats' => $watchlistStatsService->calculateStats($watchlistItemRepository->findByUserFiltered($user)),
            'categories' => $categoryRepository->findAll(),
            'currentStatus' => $status,
            'currentCategoryId' => $categoryId,
        ]);
    }

    #[Route('/ajouter/{movieId}', name: 'app_watchlist_add', requirements: ['movieId' => '\d+'], methods: ['GET', 'POST'])]
    public function add(
        #[MapEntity(id: 'movieId')] Movie $movie,
        Request $request,
        EntityManagerInterface $entityManager,
        WatchlistItemRepository $watchlistItemRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if (null !== $watchlistItemRepository->findOneBy(['user' => $user, 'movie' => $movie])) {
            $this->addFlash('warning', 'Ce film est déjà dans votre watchlist.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        $item = new WatchlistItem();
        $item->setUser($user);
        $item->setMovie($movie);

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($item);
            $entityManager->flush();

            $this->addFlash('success', 'Le film a été ajouté à votre watchlist.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('watchlist/add.html.twig', [
            'movie' => $movie,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_watchlist_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        #[MapEntity(id: 'id')] WatchlistItem $item,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessOwner($item);

        $form = $this->createForm(WatchlistItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Votre watchlist a été mise à jour.');

            return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('watchlist/edit.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_watchlist_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        #[MapEntity(id: 'id')] WatchlistItem $item,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessOwner($item);

        if (!$this->isCsrfTokenValid('delete'.$item->getId(), $request->getPayload()->getString('_token'))) {
            throw new AccessDeniedException('Jeton CSRF invalide : la suppression a été refusée.');
        }

        $entityManager->remove($item);
        $entityManager->flush();

        $this->addFlash('warning', 'Le film a été retiré de votre watchlist.');

        return $this->redirectToRoute('app_watchlist_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Contrôle anti-IDOR : un utilisateur ne peut agir que sur sa propre watchlist.
     */
    private function denyAccessUnlessOwner(WatchlistItem $item): void
    {
        if ($item->getUser() !== $this->getUser()) {
            throw new AccessDeniedException('Vous ne pouvez pas accéder à la watchlist d’un autre utilisateur.');
        }
    }

    private function normalizeStatus(mixed $status): ?string
    {
        if (!\is_string($status) || '' === $status) {
            return null;
        }

        return \in_array($status, [WatchlistItem::STATUS_TO_WATCH, WatchlistItem::STATUS_WATCHED], true)
            ? $status
            : null;
    }

    private function normalizeCategoryId(mixed $categoryId): ?int
    {
        if (!\is_string($categoryId) || '' === $categoryId || !ctype_digit($categoryId)) {
            return null;
        }

        return (int) $categoryId;
    }
}
