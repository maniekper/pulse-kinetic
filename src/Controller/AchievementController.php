<?php

namespace App\Controller;

use App\Entity\Machine;
use App\Entity\MachineRecord;
use App\Entity\WorkoutPlan;
use App\Entity\WorkoutSet;
use App\Service\EstimatedProgressionCalculatorService;
use App\Service\LoadCalculatorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AchievementController extends AbstractController
{
    #[Route('/achievements', name: 'app_achievements')]
    public function index(EntityManagerInterface $em, LoadCalculatorService $loadCalculator): Response
    {
        /** @var \App\Entity\User|null $user */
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
        $records = $em->getRepository(MachineRecord::class)->findBy(
            ['user' => $user],
            ['maxWeight' => 'DESC']
        );

        // 3. Maszyny do wykresu (min. 2 sesje) + progres do rejestru maksymów
        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $sets = $em->createQuery(
            'SELECT ws, s, m
             FROM App\Entity\WorkoutSet ws
             JOIN ws.workoutSession s
             JOIN ws.machine m
             WHERE s.user = :user
               AND ws.isCompleted = true
               AND ws.reps > 0
             ORDER BY s.startedAt ASC, ws.loggedAt ASC'
        )
            ->setParameter('user', $user)
            ->getResult();

        $byMachine = [];
        /** @var WorkoutSet $set */
        foreach ($sets as $set) {
            $machine = $set->getMachine();
            $session = $set->getWorkoutSession();
            if (!$machine || !$session) {
                continue;
            }

            $weight = (float) $set->getWeight();
            $effectiveWeight = $loadCalculator->calculateEffectiveWeight($machine, $weight, $userBodyWeight);
            if ($effectiveWeight <= 0.0) {
                continue;
            }

            $mId = $machine->getId();
            $sId = $session->getId() ?? spl_object_id($session);

            if (!isset($byMachine[$mId])) {
                $byMachine[$mId] = [
                    'machine' => $machine,
                    'sessions' => [],
                ];
            }

            $byMachine[$mId]['sessions'][$sId] = max(
                $byMachine[$mId]['sessions'][$sId] ?? 0.0,
                $effectiveWeight
            );
        }

        $chartMachines = [];
        $progressByMachine = [];

        foreach ($byMachine as $mId => $entry) {
            $sessionWeights = array_values($entry['sessions']);
            $sessionsCount = count($sessionWeights);
            $first = (float) ($sessionWeights[0] ?? 0.0);
            $last = (float) ($sessionWeights[$sessionsCount - 1] ?? 0.0);
            $delta = $sessionsCount >= 2 ? round($last - $first, 1) : 0.0;
            $progressPct = ($sessionsCount >= 2 && $first > 0.0)
                ? round(($delta / $first) * 100, 1)
                : 0.0;

            $progressByMachine[$mId] = [
                'sessionsCount' => $sessionsCount,
                'delta' => $delta,
                'progressPct' => $progressPct,
            ];

            if ($sessionsCount < 2) {
                continue;
            }

            $chartMachines[] = [
                'machine' => $entry['machine'],
                'sessionsCount' => $sessionsCount,
                'delta' => $delta,
                'progressPct' => $progressPct,
                'hasChanged' => abs($delta) >= 0.5,
            ];
        }

        usort($chartMachines, static function (array $a, array $b): int {
            if ($a['hasChanged'] !== $b['hasChanged']) {
                return $b['hasChanged'] <=> $a['hasChanged'];
            }
            return strcasecmp((string) $a['machine']->getName(), (string) $b['machine']->getName());
        });

        $recordItems = [];
        foreach ($records as $record) {
            $mId = $record->getMachine()?->getId();
            $meta = ($mId !== null && isset($progressByMachine[$mId]))
                ? $progressByMachine[$mId]
                : ['sessionsCount' => 0, 'delta' => 0.0, 'progressPct' => 0.0];

            $recordItems[] = [
                'record' => $record,
                'sessionsCount' => $meta['sessionsCount'],
                'delta' => $meta['delta'],
                'progressPct' => $meta['progressPct'],
            ];
        }

        usort($recordItems, static function (array $a, array $b): int {
            if ($a['progressPct'] !== $b['progressPct']) {
                return $b['progressPct'] <=> $a['progressPct'];
            }
            if ($a['delta'] !== $b['delta']) {
                return $b['delta'] <=> $a['delta'];
            }
            return ((float) $b['record']->getMaxWeight()) <=> ((float) $a['record']->getMaxWeight());
        });

        // 4. Aktywny plan
        $plan = $em->getRepository(WorkoutPlan::class)->findOneBy(
            ['user' => $user],
            ['id' => 'DESC']
        );

        return $this->render('achievements/index.html.twig', [
            'totalSessions' => $totalSessions,
            'lifetimeTonnage' => $lifetimeTonnage,
            'records' => $records,
            'recordItems' => $recordItems,
            'chartMachines' => $chartMachines,
            'plan' => $plan,
        ]);
    }

    #[Route('/achievements/strength-data/{id}', name: 'app_achievements_strength_data', methods: ['GET'])]
    public function strengthData(
        Machine $machine,
        EntityManagerInterface $em,
        EstimatedProgressionCalculatorService $estimatedProgression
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

            $displayWeight = $estimatedProgression->resolveDisplayWeight($machine, $weight, $userBodyWeight);
            if ($displayWeight <= 0.0) {
                continue;
            }

            if (!isset($grouped[$sessionKey])) {
                $sessionCounter++;
                $dateObj = $session?->getStartedAt() ?? $set->getLoggedAt();
                $dateStr = $dateObj->format('d.m.Y');

                $grouped[$sessionKey] = [
                    'sessionNumber' => $sessionCounter,
                    'date' => $dateStr,
                    'label' => sprintf('S%d · %s', $sessionCounter, $dateStr),
                    'weight' => $displayWeight,
                ];
            } else {
                $grouped[$sessionKey]['weight'] = max($grouped[$sessionKey]['weight'], $displayWeight);
            }
        }

        $labels = [];
        $dates = [];
        $sessionNumbers = [];
        $weightData = [];

        foreach ($grouped as $entry) {
            $labels[] = $entry['label'];
            $dates[] = $entry['date'];
            $sessionNumbers[] = $entry['sessionNumber'];
            $weightData[] = round($entry['weight'], 1);
        }

        $estimatedWeights = count($weightData) >= 2
            ? $estimatedProgression->calculateTrajectory($user, $machine, $weightData, 'maxWeight')
            : $weightData;

        return new JsonResponse([
            'machine' => $machine->getName(),
            'isAssisted' => $machine->getLoadType() === Machine::LOAD_ASSISTED,
            'sessionCount' => count($labels),
            'sessionNumbers' => $sessionNumbers,
            'dates' => $dates,
            'labels' => $labels,
            'weight' => $weightData,
            'estimatedWeight' => $estimatedWeights,
        ]);
    }
}
