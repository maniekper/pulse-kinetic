<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\WorkoutPlan;
use App\Service\CycleReviewService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CycleReviewController extends AbstractController
{
    #[Route('/cycle/{id}/review', name: 'app_cycle_review')]
    public function review(WorkoutPlan $plan, CycleReviewService $cycleReviewService): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if ($plan->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $reviewData = $cycleReviewService->buildCycleReview($user, $plan);

        return $this->render('cycle/review.html.twig', $reviewData);
    }

    #[Route('/cycle/{id}/review/apply', name: 'app_cycle_review_apply', methods: ['POST'])]
    public function applyPriorities(WorkoutPlan $plan, Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if ($plan->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $selectedPriorityIds = array_map(
            'intval',
            $request->request->all('priority_muscles') ?? []
        );

        $request->getSession()->set('gen_priority_muscles', $selectedPriorityIds);
        $request->getSession()->set('gen_from_completed_cycle', true);

        $this->addFlash(
            'success',
            count($selectedPriorityIds) > 0
                ? 'Zapisano partie priorytetowe dla nowego cyklu. Przejdź do konfiguracji planu.'
                : 'Brak dodatkowych partii priorytetowych — nowy plan wygeneruje się standardowo.'
        );

        return $this->redirectToRoute('app_generator_start');
    }
}
