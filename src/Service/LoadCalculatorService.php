<?php

namespace App\Service;

use App\Entity\Machine;

final class LoadCalculatorService
{
    public function calculateEffectiveWeight(
        Machine $machine,
        float $enteredWeight,
        ?float $userBodyWeight = null
    ): float {
        return match ($machine->getLoadType()) {
            Machine::LOAD_ASSISTED => max(0.0, ($userBodyWeight ?? 0.0) - $enteredWeight),
            Machine::LOAD_BODYWEIGHT => max(0.0, $enteredWeight),
            Machine::LOAD_DUMBBELL_PAIR, Machine::LOAD_UNILATERAL => $enteredWeight * 2.0,
            default => $enteredWeight,
        };
    }

    public function calculateSetVolume(
        Machine $machine,
        float $enteredWeight,
        int $reps,
        ?float $userBodyWeight = null
    ): float {
        $effectiveWeight = $this->calculateEffectiveWeight($machine, $enteredWeight, $userBodyWeight);

        if ($machine->getLoadType() === Machine::LOAD_BODYWEIGHT && $enteredWeight <= 0.0) {
            return 0.0;
        }

        return $effectiveWeight * max(0, $reps);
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
            Machine::LOAD_DUMBBELL_PAIR => 'Ciężar 1 hantla (do objętości liczymy parę)',
            Machine::LOAD_UNILATERAL => 'Ciężar na 1 stronę (do objętości liczymy obie strony)',
            default => 'Ciężar całkowity',
        };
    }
}
