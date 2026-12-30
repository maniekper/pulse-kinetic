<?php

namespace App\Controller;

use App\Entity\MachineRecord;
use App\Entity\WorkoutPlan;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Machine;
use App\Entity\WorkoutSet;
use Symfony\Component\HttpFoundation\JsonResponse;

class AchievementController extends AbstractController
{
    #[Route('/achievements', name: 'app_achievements')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // 1. Analityka Globalna (Lifetime Stats)
        $stats = $em->createQuery(
            'SELECT COUNT(s.id) as totalSessions, SUM(s.totalTonnage) as lifetimeTonnage 
             FROM App\Entity\WorkoutSession s 
             WHERE s.user = :user AND s.endedAt IS NOT NULL'
        )
            ->setParameter('user', $user)
            ->getSingleResult();

        $totalSessions = (int) $stats['totalSessions'];
        $lifetimeTonnage = (float) $stats['lifetimeTonnage'];

        // 2. Rejestr Maksymów (Personal Bests)
        // Pobieramy rekordy posortowane od największego ciężaru
        $records = $em->getRepository(MachineRecord::class)->findBy(
            ['user' => $user],
            ['maxWeight' => 'DESC']
        );

        // 3. Aktywny plan (potrzebny, aby górny pasek/sidebar wiedział, co wyświetlać)
        $plan = $em->getRepository(WorkoutPlan::class)->findOneBy(
            ['user' => $user],
            ['id' => 'DESC']
        );

        return $this->render('achievements/index.html.twig', [
            'totalSessions' => $totalSessions,
            'lifetimeTonnage' => $lifetimeTonnage,
            'records' => $records,
            'plan' => $plan,
        ]);
    }
    #[Route('/achievements/strength-data/{id}', name: 'app_achievements_strength_data', methods: ['GET'])]
    public function strengthData(
        Machine $machine,
        EntityManagerInterface $em,
        \App\Service\EstimatedProgressionCalculatorService $estimatedProgression
    ): JsonResponse {
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'Unauthorized'], 401);
        }

        $sets = $em->createQuery(
            'SELECT ws, s
             FROM App\Entity\WorkoutSet ws
             JOIN ws.workoutSession s
             WHERE s.user = :user
               AND ws.machine = :machine
               AND ws.isCompleted = true
               AND ws.weight > 0
               AND ws.reps > 0
             ORDER BY s.startedAt ASC, ws.loggedAt ASC'
        )
            ->setParameter('user', $user)
            ->setParameter('machine', $machine)
            ->getResult();

        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $grouped = [];
        $sessionCounter = 0;

        /** @var WorkoutSet $set */
        foreach ($sets as $set) {
            $session = $set->getWorkoutSession();
            $sessionKey = $session ? 's_' . $session->getId() : 'd_' . $set->getLoggedAt()->format('Y-m-d');
            $weight = (float) $set->getWeight();
            $reps = (int) $set->getReps();

            $displayWeight = $estimatedProgression->resolveDisplayWeight($machine, $weight, $userBodyWeight);
            $oneRm = $reps === 1 ? $displayWeight : round($displayWeight * (1 + $reps / 30), 1);

            if (!isset($grouped[$sessionKey])) {
                $sessionCounter++;
                $dateObj = $session?->getStartedAt() ?? $set->getLoggedAt();
                $dateStr = $dateObj->format('d.m.Y');

                $grouped[$sessionKey] = [
                    'sessionNumber' => $sessionCounter,
                    'date' => $dateStr,
                    'label' => sprintf('S%d · %s', $sessionCounter, $dateStr),
                    'oneRm' => $oneRm,
                    'maxWeight' => $displayWeight,
                ];
            } else {
                $grouped[$sessionKey]['oneRm'] = max($grouped[$sessionKey]['oneRm'], $oneRm);
                $grouped[$sessionKey]['maxWeight'] = max($grouped[$sessionKey]['maxWeight'], $displayWeight);
            }
        }

        $labels = [];
        $dates = [];
        $sessionNumbers = [];
        $oneRmData = [];
        $maxWeightData = [];

        foreach ($grouped as $entry) {
            $labels[] = $entry['label'];
            $dates[] = $entry['date'];
            $sessionNumbers[] = $entry['sessionNumber'];
            $oneRmData[] = round($entry['oneRm'], 1);
            $maxWeightData[] = round($entry['maxWeight'], 1);
        }

        return new JsonResponse([
            'machine' => $machine->getName(),
            'isAssisted' => $machine->getLoadType() === Machine::LOAD_ASSISTED,
            'sessionCount' => count($labels),
            'sessionNumbers' => $sessionNumbers,
            'dates' => $dates,
            'labels' => $labels,
            'oneRm' => $oneRmData,
            'maxWeight' => $maxWeightData,
            'estimatedOneRm' => $estimatedProgression->calculateTrajectory($user, $machine, $oneRmData, 'oneRm'),
            'estimatedMaxWeight' => $estimatedProgression->calculateTrajectory($user, $machine, $maxWeightData, 'maxWeight'),
        ]);
    }
}
