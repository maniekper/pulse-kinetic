<?php

namespace App\Controller\Api;

use App\Entity\WorkoutSession;
use App\Entity\WorkoutSet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class WorkoutSessionSyncController extends AbstractController
{
    #[Route('/api/workout/session/sync', name: 'api_workout_session_sync', methods: ['POST'])]
    public function __invoke(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $token = (string) $request->headers->get('X-CSRF-Token', '');
        if (!$this->isCsrfTokenValid('workout_session_sync', $token)) {
            return $this->json(['error' => 'Invalid CSRF token'], 403);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['sessionId'])) {
            return $this->json(['error' => 'Invalid payload'], 400);
        }

        /** @var WorkoutSession|null $session */
        $session = $em->getRepository(WorkoutSession::class)->find((int) $data['sessionId']);
        if (!$session || $session->getUser() !== $this->getUser()) {
            return $this->json(['error' => 'Not found'], 404);
        }

        if ($session->getEndedAt() !== null) {
            return $this->json([
                'ok' => true,
                'synced' => false,
                'status' => 'finished',
            ]);
        }

        $incomingUpdatedAt = (int) ($data['updatedAt'] ?? 0);
        $setsPayload = is_array($data['sets'] ?? null) ? $data['sets'] : [];
        $updatedCount = 0;

        if ($setsPayload !== []) {
            $sessionSetsById = [];
            foreach ($session->getWorkoutSets() as $workoutSet) {
                if ($workoutSet instanceof WorkoutSet && $workoutSet->getId() !== null) {
                    $sessionSetsById[$workoutSet->getId()] = $workoutSet;
                }
            }

            foreach ($setsPayload as $item) {
                if (!is_array($item) || empty($item['id'])) {
                    continue;
                }

                $setId = (int) $item['id'];
                if (!isset($sessionSetsById[$setId])) {
                    continue;
                }

                $set = $sessionSetsById[$setId];

                // Nie nadpisuj już zatwierdzonych serii przez szkic z localStorage
                if ($set->isCompleted()) {
                    continue;
                }

                if (array_key_exists('weight', $item) && $item['weight'] !== null && $item['weight'] !== '') {
                    $set->setWeight((float) $item['weight']);
                }

                if (array_key_exists('reps', $item) && $item['reps'] !== null && $item['reps'] !== '') {
                    $set->setReps((int) $item['reps']);
                }

                $set->setLoggedAt(new \DateTime());
                $updatedCount++;
            }
        }

        $serverUpdatedAt = (int) round(microtime(true) * 1000);
        $em->flush();

        return $this->json([
            'ok' => true,
            'synced' => true,
            'incomingUpdatedAt' => $incomingUpdatedAt,
            'serverUpdatedAt' => $serverUpdatedAt,
            'setsCount' => count($setsPayload),
            'updatedCount' => $updatedCount,
        ]);
    }
}
