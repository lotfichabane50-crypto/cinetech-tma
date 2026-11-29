<?php

namespace App\Controller;

use App\Entity\Movie;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReviewController extends AbstractController
{
    #[Route(
        '/catalogue/{id}/avis',
        name: 'app_review_new',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST']
    )]
    #[IsGranted('ROLE_USER')]
    public function new(
        Movie $movie,
        Request $request,
        EntityManagerInterface $entityManager,
        ReviewRepository $reviewRepository
    ): Response {
        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $this->getUser();

            $review->setMovie($movie);
            $review->setUser($user);

            $entityManager->persist($review);
            $entityManager->flush();

            $this->addFlash('success', 'Votre avis a bien été publié.');

            return $this->redirectToRoute(
                'app_movie_show',
                ['id' => $movie->getId()],
                Response::HTTP_SEE_OTHER
            );
        }

        return $this->render('review/new.html.twig', [
            'movie' => $movie,
            'form' => $form,
            'reviews' => $reviewRepository->findByMovieWithAuthor((int) $movie->getId()),
        ]);
    }
}
