<?php

namespace App\Controller;

use App\Entity\WorkoutPlan;
use App\Entity\WorkoutSession;
use App\Entity\WorkoutSet;
use App\Repository\MachineRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(Request $request, EntityManagerInterface $em, MachineRepository $machineRepo): Response
    {
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Automatyczny powrót do niezakończonej sesji (chyba że przekazano ?stay=1)
        if (!$request->query->getBoolean('stay', false)) {
            $activeSession = $em->getRepository(WorkoutSession::class)->findOneBy(
                ['user' => $user, 'endedAt' => null],
                ['id' => 'DESC']
            );

            if ($activeSession) {
                return $this->redirectToRoute('app_tracker_session', [
                    'id' => $activeSession->getId(),
                ]);
            }
        }

        $plan = $em->getRepository(WorkoutPlan::class)->findOneBy(['user' => $user], ['id' => 'DESC']);

        if (!$plan) {
            $this->addFlash('warning', 'Witaj w systemie! Zanim ruszysz, wygeneruj swój pierwszy protokół operacyjny.');
            return $this->redirectToRoute('app_generator_start');
        }

        // --- ZLICZAMY TYLKO FIZYCZNIE ZAKOŃCZONE SESJE DLA BIEŻĄCEGO PLANU ---
        $completedSessionsCount = 0;
        $totalSessionsInCycle = 0;

        if ($plan) {
            $completedSessionsCount = (int) $em->createQuery(
                'SELECT COUNT(s.id) FROM App\Entity\WorkoutSession s WHERE s.workoutPlan = :plan AND s.endedAt IS NOT NULL'
            )
                ->setParameter('plan', $plan)
                ->getSingleScalarResult();

            $uniqueDaysCount = count($em->getRepository(\App\Entity\WorkoutExercise::class)->createQueryBuilder('e')
                ->select('e.dayNumber')
                ->where('e.workoutPlan = :plan')
                ->setParameter('plan', $plan)
                ->groupBy('e.dayNumber')
                ->getQuery()
                ->getResult());

            $weeks = 4;
            if (preg_match('/\/ (\d+) tyg/', $plan->getName(), $matches)) {
                $weeks = (int) $matches[1];
            }
            $totalSessionsInCycle = $uniqueDaysCount * $weeks;
        }

        $sessions = $em->getRepository(WorkoutSession::class)->findBy(['user' => $user]);
        $totalTonnage = 0;
        foreach ($sessions as $session) {
            if ($session->getEndedAt() !== null) {
                $totalTonnage += $session->getTotalTonnage();
            }
        }

        $maxLifts = $em->createQueryBuilder()
            ->select('m.name as machineName, r.maxWeight as maxWeight, r.maxRepsAtMaxWeight as reps')
            ->from(\App\Entity\MachineRecord::class, 'r')
            ->join('r.machine', 'm')
            ->where('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.maxWeight', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();

        $estimatedTimeMinutes = 0;
        if ($plan && $user instanceof \App\Entity\User && $user->getCurrentGoal()) {
            $goal = $user->getCurrentGoal();
            $totalSeconds = 600;

            // 1. Zbieramy dni, w których fizycznie mamy przypisane ćwiczenia
            $activeDays = [];
            foreach ($plan->getWorkoutExercises() as $ex) {
                $day = $ex->getDayNumber();
                if (!in_array($day, $activeDays)) {
                    $activeDays[] = $day;
                }
            }
            sort($activeDays);

            // 2. Jeśli po wykluczeniach plan jest całkowicie pusty, kierujemy do generatora
            if (empty($activeDays)) {
                $this->addFlash('warning', 'Wszystkie ćwiczenia z tego planu zostały wykluczone lub usunięte. Wygeneruj nowy plan.');
                return $this->redirectToRoute('app_generator_start');
            }

            // 3. Wyliczamy następny AKTYWNY dzień treningowy
            $activeDaysCount = count($activeDays);
            $activeDayIndex = $completedSessionsCount % $activeDaysCount;
            $nextDayNumber = $activeDays[$activeDayIndex];

            // 4. Obliczamy czas tylko dla przypisanych i przefiltrowanych ćwiczeń na ten dzień
            foreach ($plan->getWorkoutExercises() as $workoutExercise) {
                if ($workoutExercise->getDayNumber() === $nextDayNumber) {
                    $machine = $workoutExercise->getMachine();
                    $sets = $workoutExercise->getSets();

                    $repsRaw = $workoutExercise->getReps();
                    $repsArray = explode('-', $repsRaw);
                    $avgReps = (count($repsArray) === 2) ? ((int)$repsArray[0] + (int)$repsArray[1]) / 2 : (int)$repsArray[0];

                    $workTime = $sets * $avgReps * 4;

                    $restTimePerSet = ($machine && $machine->getMechanicType() === 'compound')
                        ? $goal->getRestCompoundSeconds()
                        : $goal->getRestIsolationSeconds();

                    $restTime = ($sets > 0 ? $sets - 1 : 0) * $restTimePerSet;
                    $transitionTime = $goal->getRestBetweenMachinesSeconds();

                    $totalSeconds += $workTime + $restTime + $transitionTime;
                }
            }
            $estimatedTimeMinutes = (int) round($totalSeconds / 60);
        }

        $chartData = [];
        $maxChartValue = 0;
        $today = new \DateTime();

        for ($i = 6; $i >= 0; $i--) {
            $date = (clone $today)->modify("-{$i} days");
            $dayName = strtoupper($date->format('D'));

            $dayTonnage = 0;
            foreach ($sessions as $session) {
                if ($session->getStartedAt() && $session->getStartedAt()->format('Y-m-d') === $date->format('Y-m-d')) {
                    $dayTonnage += $session->getTotalTonnage();
                }
            }

            $chartData[] = [
                'day' => $dayName,
                'tonnage' => $dayTonnage
            ];

            if ($dayTonnage > $maxChartValue) {
                $maxChartValue = $dayTonnage;
            }
        }

        if ($maxChartValue === 0) {
            $maxChartValue = 1;
        }

        return $this->render('dashboard/index.html.twig', [
            'plan' => $plan,
            'totalTonnage' => $totalTonnage,
            'completedSessionsCount' => $completedSessionsCount,
            'totalSessionsInCycle' => $totalSessionsInCycle,
            'maxLifts' => $maxLifts,
            'chartData' => $chartData,
            'maxChartValue' => $maxChartValue,
            'estimatedTimeMinutes' => $estimatedTimeMinutes,
            'allMachines' => $machineRepo->findAll(),
            'nextDayNumber' => $nextDayNumber ?? 1,
        ]);
    }
}
