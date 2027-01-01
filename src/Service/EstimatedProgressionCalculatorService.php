<?php

namespace App\Service;

use App\Entity\Machine;
use App\Entity\User;

final class EstimatedProgressionCalculatorService
{
    public function __construct(
        private readonly LoadCalculatorService $loadCalculator,
    ) {}

    /**
     * Wyznacza szacowaną/docelową trajektorię na kolejne sesje treningowe.
     *
     * @param float[] $actualValues Wartości z bazy dla kolejnych sesji (1RM lub maxWeight)
     * @return float[]
     */
    public function calculateTrajectory(
        User $user,
        Machine $machine,
        array $actualValues,
        string $metric = 'oneRm'
    ): array {
        $count = count($actualValues);
        if ($count === 0) {
            return [];
        }

        $baseline = (float) $actualValues[0];
        $goalName = mb_strtolower((string) ($user->getCurrentGoal()?->getName() ?? ''));

        $isStrength = str_contains($goalName, 'sił') || str_contains($goalName, 'sil');
        $isCut = str_contains($goalName, 'redukc') || str_contains($goalName, 'rzeźb') || str_contains($goalName, 'rzez');

        $baseStep = (float) ($machine->getIncrementStep() ?? 0);
        if ($baseStep <= 0) {
            $baseStep = 2.5;
        }

        $isAssisted = $machine->getLoadType() === Machine::LOAD_ASSISTED;

        // Współczynnik tempa na sesję (w procentach bazowego kroku)
        $stepMultiplier = match (true) {
            $metric === 'oneRm' && $isStrength => 0.65,
            $metric === 'oneRm' && $isCut => 0.25,
            $metric === 'oneRm' => 0.45,
            $isStrength => 0.55,
            $isCut => 0.20,
            default => 0.35,
        };

        $perSessionDelta = max(0.5, round($baseStep * $stepMultiplier, 1));
        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $trajectory = [];
        for ($i = 0; $i < $count; $i++) {
            if ($i === 0) {
                $trajectory[] = round($baseline, 1);
                continue;
            }

            if ($isAssisted) {
                // Dla asysty na stosie postęp to stopniowa redukcja ciężaru odciążającego (w stronę 0 kg)
                $target = max(0.0, $baseline - ($i * $perSessionDelta));
                if ($userBodyWeight !== null && $userBodyWeight > 0) {
                    $target = min($target, $userBodyWeight);
                }
            } else {
                $target = $baseline + ($i * $perSessionDelta);
            }

            $trajectory[] = round($target, 1);
        }

        return $trajectory;
    }

    public function resolveDisplayWeight(
        Machine $machine,
        float $weight,
        ?float $userBodyWeight
    ): float {
        $loadType = $machine->getLoadType();

        if (
            ($loadType === Machine::LOAD_ASSISTED || $loadType === Machine::LOAD_PUSHUP)
            && $userBodyWeight !== null
            && $userBodyWeight > 0
        ) {
            return $this->loadCalculator->calculateEffectiveWeight($machine, $weight, $userBodyWeight);
        }

        return $weight;
    }
}
