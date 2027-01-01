<?php

namespace App\Service;

use App\Entity\Machine;
use App\Entity\User;

class WorkoutCalculatorService
{
    public function __construct(
        private readonly ?LoadCalculatorService $loadCalculator = null,
    ) {}

    /**
     * Zwraca docelowy zakres powtórzeń, czas przerwy oraz metadane obciążenia.
     */
    public function calculateTargets(User $user, Machine $machine): array
    {
        $goal = $user->getCurrentGoal();
        $loadType = $machine->getLoadType();

        // Zabezpieczenie: domyślne wartości, jeśli użytkownik nie ma jeszcze wybranego celu
        if (!$goal) {
            $repsMin = 8;
            $repsMax = 12;
            $restSeconds = 90;
        } else {
            // Sprawdzamy typ mechaniki wybranej maszyny
            $isCompound = $machine->getMechanicType() === 'compound';

            $repsMin = (int) ($isCompound ? $goal->getBaseCompoundRepsMin() : $goal->getBaseIsolationRepsMin());
            $repsMax = (int) ($isCompound ? $goal->getBaseCompoundRepsMax() : $goal->getBaseIsolationRepsMax());
            $restSeconds = (int) ($isCompound ? $goal->getRestCompoundSeconds() : $goal->getRestIsolationSeconds());
        }

        // Dla ćwiczeń czysto z masą ciała poszerzamy zakres pod progresję powtórzeniami
        if ($loadType === Machine::LOAD_BODYWEIGHT) {
            $repsMin = max($repsMin, 8);
            $repsMax = max($repsMax, 15);
        } elseif ($loadType === Machine::LOAD_PUSHUP) {
            $repsMin = max($repsMin, 10);
            $repsMax = max($repsMax, 15);
        }

        return [
            'repsMin' => $repsMin,
            'repsMax' => $repsMax,
            'restSeconds' => $restSeconds,
            'loadType' => $loadType,
            'progressionMode' => $this->resolveProgressionMode($loadType),
            'inputHint' => $this->resolveInputHint($machine),
            'bodyWeightRequired' => $loadType === Machine::LOAD_ASSISTED,
        ];
    }

    public function resolveProgressionMode(string $loadType): string
    {
        return match ($loadType) {
            Machine::LOAD_ASSISTED => 'decrease_assistance',
            Machine::LOAD_BODYWEIGHT, Machine::LOAD_PUSHUP => 'reps_first',
            default => 'increase_weight',
        };
    }

    public function resolveInputHint(Machine $machine): string
    {
        if ($this->loadCalculator !== null) {
            return $this->loadCalculator->getInputHint($machine);
        }

        return match ($machine->getLoadType()) {
            Machine::LOAD_ASSISTED => 'Asysta na stosie (odejmowane od masy ciała)',
            Machine::LOAD_BODYWEIGHT => 'Ciężar dodatkowy (0 kg = sama masa ciała)',
            Machine::LOAD_PUSHUP => 'Ciężar dodatkowy (0 kg = ~65% masy ciała)',
            Machine::LOAD_DUMBBELL_PAIR => 'Ciężar 1 hantla (do objętości liczymy parę)',
            Machine::LOAD_UNILATERAL => 'Ciężar na 1 stronę (do objętości liczymy obie strony)',
            default => 'Ciężar całkowity',
        };
    }
}
