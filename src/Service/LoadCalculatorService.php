<?php

namespace App\Service;

use App\Entity\Machine;

final class LoadCalculatorService
{
    public const PUSHUP_BODYWEIGHT_RATIO = 0.65;

    public function calculateEffectiveWeight(
        Machine $machine,
        float $enteredWeight,
        ?float $userBodyWeight = null
    ): float {
        $extraWeight = max(0.0, $enteredWeight);

        return match ($machine->getLoadType()) {
            Machine::LOAD_ASSISTED => max(0.0, ($userBodyWeight ?? 0.0) - $extraWeight),
            Machine::LOAD_BODYWEIGHT => $extraWeight,
            Machine::LOAD_PUSHUP => ($userBodyWeight !== null && $userBodyWeight > 0.0)
                ? round(($userBodyWeight * self::PUSHUP_BODYWEIGHT_RATIO) + $extraWeight, 1)
                : $extraWeight,
            Machine::LOAD_DUMBBELL_PAIR, Machine::LOAD_UNILATERAL => $extraWeight * 2.0,
            default => $enteredWeight,
        };
    }

    public function calculateSetVolume(
        Machine $machine,
        float $enteredWeight,
        int $reps,
        ?float $userBodyWeight = null
    ): float {
        $safeReps = max(0, $reps);
        if ($safeReps === 0) {
            return 0.0;
        }

        if ($machine->getLoadType() === Machine::LOAD_BODYWEIGHT && $enteredWeight <= 0.0) {
            return 0.0;
        }

        $effectiveWeight = $this->calculateEffectiveWeight($machine, $enteredWeight, $userBodyWeight);

        return $effectiveWeight * $safeReps;
    }

    public function suggestNextWeight(Machine $machine, float $currentWeight): float
    {
        $step = $machine->getIncrementStep() ?? 2.5;

        return match ($machine->getLoadType()) {
            Machine::LOAD_ASSISTED => max(0.0, $currentWeight - $step),
            Machine::LOAD_BODYWEIGHT => $currentWeight,
            default => $currentWeight + $step,
        };
    }

    public function getInputHint(Machine $machine): string
    {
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
