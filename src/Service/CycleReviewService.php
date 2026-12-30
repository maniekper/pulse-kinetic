<?php

namespace App\Service;

use App\Entity\Muscle;
use App\Entity\User;
use App\Entity\WorkoutPlan;
use App\Entity\WorkoutSession;
use App\Entity\WorkoutSet;
use App\Repository\MuscleRepository;
use Doctrine\ORM\EntityManagerInterface;

class CycleReviewService
{
    public function __construct(
        private MuscleRepository $muscleRepository,
        private EntityManagerInterface $entityManager,
        private LoadCalculatorService $loadCalculator,
    ) {}

    /**
     * Buduje pełny raport z zakończonego cyklu: cieniowanie partii,
     * dane do wykresu trendu oraz podpowiedź partii wymagających poprawy.
     *
     * @return array<string, mixed>
     */
    public function buildCycleReview(User $user, WorkoutPlan $plan): array
    {
        $muscles = $this->muscleRepository->findAll();

        // Pobieramy sesje należące do danego planu wraz z seriami (bez N+1)
        $sessions = $this->entityManager->createQuery(
            'SELECT s, ws, m
             FROM App\Entity\WorkoutSession s
             LEFT JOIN s.workoutSets ws
             LEFT JOIN ws.machine m
             WHERE s.user = :user
               AND s.workoutPlan = :plan
             ORDER BY s.startedAt ASC, ws.loggedAt ASC'
        )
            ->setParameter('user', $user)
            ->setParameter('plan', $plan)
            ->getResult();

        // Fallback tylko wtedy, gdy ten plan nie ma jeszcze żadnych sesji
        if (empty($sessions)) {
            $sessions = $this->entityManager->createQuery(
                'SELECT s, ws, m
                 FROM App\Entity\WorkoutSession s
                 LEFT JOIN s.workoutSets ws
                 LEFT JOIN ws.machine m
                 WHERE s.user = :user
                 ORDER BY s.startedAt ASC, ws.loggedAt ASC'
            )
                ->setParameter('user', $user)
                ->getResult();
        }

        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $relevantSets = [];
        $sessionSeries = []; // [sessionId => ['label' => ..., 'maxWeight' => ..., 'volume' => ...]]

        /** @var WorkoutSession $session */
        foreach ($sessions as $session) {
            $sessionId = $session->getId() ?? spl_object_id($session);
            $sessionDate = $session->getStartedAt()?->format('d.m') ?? ('Sesja #' . $sessionId);

            foreach ($session->getWorkoutSets() as $set) {
                if (!$set instanceof WorkoutSet || !$set->isCompleted()) {
                    continue;
                }

                $machine = $set->getMachine();
                $weight = (float) ($set->getWeight() ?? 0);
                $reps = (int) ($set->getReps() ?? 0);
                if (!$machine || $weight < 0 || $reps <= 0) {
                    continue;
                }

                $effectiveWeight = $this->loadCalculator->calculateEffectiveWeight(
                    $machine,
                    $weight,
                    $userBodyWeight
                );

                if ($effectiveWeight <= 0.0) {
                    continue;
                }

                $relevantSets[] = $set;

                if (!isset($sessionSeries[$sessionId])) {
                    $sessionSeries[$sessionId] = [
                        'label' => $sessionDate,
                        'maxWeight' => 0.0,
                        'volume' => 0.0,
                    ];
                }

                $sessionSeries[$sessionId]['maxWeight'] = max(
                    $sessionSeries[$sessionId]['maxWeight'],
                    $effectiveWeight
                );
                $sessionSeries[$sessionId]['volume'] += round(
                    $this->loadCalculator->calculateSetVolume($machine, $weight, $reps, $userBodyWeight),
                    2
                );
            }
        }

        $muscleStats = [];
        $suggestedPriorityIds = [];

        foreach ($muscles as $muscle) {
            if (!$muscle instanceof Muscle) {
                continue;
            }

            $muscleId = $muscle->getId();
            $muscleName = (string) $muscle->getName();

            $matchingSets = array_values(array_filter(
                $relevantSets,
                fn(WorkoutSet $s) => $this->setTargetsMuscle($s, $muscleName)
            ));

            $progressPct = $this->calculateMuscleProgressPct($matchingSets, $userBodyWeight);
            $shadeLevel = $this->resolveShadeLevel($progressPct, count($matchingSets));

            if ($shadeLevel === 'low' || $shadeLevel === 'stagnant') {
                $suggestedPriorityIds[] = $muscleId;
            }

            $muscleStats[] = [
                'id' => $muscleId,
                'name' => $muscleName,
                'slug' => $this->slugifyMuscle($muscleName),
                'setsCount' => count($matchingSets),
                'progressPct' => $progressPct,
                'shadeLevel' => $shadeLevel, // 'strong' | 'moderate' | 'low' | 'stagnant' | 'none'
                'shadeLabel' => $this->resolveShadeLabel($shadeLevel),
            ];
        }

        $chartLabels = [];
        $chartMaxWeights = [];
        $chartVolumes = [];
        foreach (array_slice(array_values($sessionSeries), -12) as $point) {
            $chartLabels[] = $point['label'];
            $chartMaxWeights[] = round($point['maxWeight'], 1);
            $chartVolumes[] = round($point['volume'], 1);
        }

        $goalName = (string) ($user->getCurrentGoal()?->getName() ?? 'Trening');

        return [
            'plan' => $plan,
            'goalName' => $goalName,
            'goalMode' => $this->resolveGoalMode($goalName), // 'strength' | 'hypertrophy' | 'cut'
            'muscles' => $muscleStats,
            'suggestedPriorityIds' => $suggestedPriorityIds,
            'chart' => [
                'labels' => $chartLabels,
                'maxWeights' => $chartMaxWeights,
                'volumes' => $chartVolumes,
            ],
        ];
    }

    public function resolveGoalMode(string $goalName): string
    {
        $lower = mb_strtolower($goalName);
        if (str_contains($lower, 'sił') || str_contains($lower, 'sil')) {
            return 'strength';
        }
        if (str_contains($lower, 'redukc') || str_contains($lower, 'rzeźb') || str_contains($lower, 'rzez')) {
            return 'cut';
        }

        return 'hypertrophy';
    }

    private function setTargetsMuscle(WorkoutSet $set, string $muscleName): bool
    {
        $machine = $set->getMachine();
        if (!$machine) {
            return false;
        }

        foreach ($machine->getPrimaryMuscles() as $primary) {
            if ($primary->getName() === $muscleName) {
                return true;
            }
        }

        return false;
    }

    /**
     * Porównuje szacowany 1RM (wzór Epleya na ciężarze efektywnym) z pierwszej połowy cyklu do drugiej połowy cyklu.
     * @param WorkoutSet[] $sets
     */
    private function calculateMuscleProgressPct(array $sets, ?float $userBodyWeight): float
    {
        if (count($sets) < 2) {
            return 0.0;
        }

        $half = (int) floor(count($sets) / 2);
        $firstHalf = array_slice($sets, 0, max(1, $half));
        $secondHalf = array_slice($sets, max(1, $half));

        $avgFirst = $this->averageEstimated1Rm($firstHalf, $userBodyWeight);
        $avgSecond = $this->averageEstimated1Rm($secondHalf, $userBodyWeight);

        if ($avgFirst <= 0.0) {
            return 0.0;
        }

        return round((($avgSecond - $avgFirst) / $avgFirst) * 100, 1);
    }

    /**
     * @param WorkoutSet[] $sets
     */
    private function averageEstimated1Rm(array $sets, ?float $userBodyWeight): float
    {
        if (empty($sets)) {
            return 0.0;
        }

        $sum = 0.0;
        $counted = 0;

        foreach ($sets as $set) {
            $machine = $set->getMachine();
            if (!$machine) {
                continue;
            }

            $w = $this->loadCalculator->calculateEffectiveWeight(
                $machine,
                (float) ($set->getWeight() ?? 0),
                $userBodyWeight
            );
            $r = (int) ($set->getReps() ?? 0);

            if ($w <= 0.0 || $r <= 0) {
                continue;
            }

            $sum += $w * (1.0 + ($r / 30.0));
            $counted++;
        }

        return $counted > 0 ? $sum / $counted : 0.0;
    }

    private function resolveShadeLevel(float $progressPct, int $setsCount): string
    {
        if ($setsCount === 0) {
            return 'none';
        }
        if ($progressPct >= 5.0) {
            return 'strong';
        }
        if ($progressPct > 0.5) {
            return 'moderate';
        }
        if ($progressPct >= -1.0) {
            return 'stagnant';
        }

        return 'low';
    }

    private function resolveShadeLabel(string $level): string
    {
        return match ($level) {
            'strong' => 'Wyraźny progres',
            'moderate' => 'Umiarkowany progres',
            'stagnant' => 'Brak progresu / stagnacja',
            'low' => 'Spadek bodźca',
            default => 'Brak serii',
        };
    }

    private function slugifyMuscle(string $name): string
    {
        $clean = mb_strtolower(trim($name));
        $clean = preg_replace('/\s*-\s*/u', '-', $clean) ?? $clean;
        $clean = str_replace(['(', ')'], '', $clean);
        $clean = preg_replace('/\s+/u', '-', $clean) ?? $clean;

        return match ($clean) {
            'prosty-brzucha' => 'prosty-brzuch',
            'skośne-brzucha' => 'skośne-brzuch',
            default => $clean,
        };
    }
}
