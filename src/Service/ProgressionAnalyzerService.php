<?php

namespace App\Service;

use App\Entity\Machine;
use App\Entity\User;
use App\Entity\WorkoutSet;

class ProgressionAnalyzerService
{
    public function __construct(private WorkoutCalculatorService $calculator) {}

    public function analyzeSet(WorkoutSet $currentSet, int $targetReps, bool $isCompound = true): array
    {
        $weight = (float) $currentSet->getWeight();
        $reps = (int) $currentSet->getReps();
        $machine = $currentSet->getMachine();
        $user = $currentSet->getWorkoutSession()->getUser();

        $loadType = $machine->getLoadType();
        $isAssisted = $loadType === Machine::LOAD_ASSISTED;
        $isBodyweight = $loadType === Machine::LOAD_BODYWEIGHT;
        $isPushup = $loadType === Machine::LOAD_PUSHUP;
        $isPureBodyweight = ($isBodyweight || $isPushup) && $weight <= 0.0;

        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $increment = $this->resolveEffectiveIncrement($user, $machine, $weight);
        $safeIncrement = $increment > 0 ? $increment : 2.5;

        $goalName = strtolower((string) ($user->getCurrentGoal()?->getName() ?? ''));
        $isCutOrTone = str_contains($goalName, 'redukc')
            || str_contains($goalName, 'rzeźb')
            || str_contains($goalName, 'rzez');
        $isStrength = str_contains($goalName, 'sił')
            || str_contains($goalName, 'sil');

        $targets = $this->calculator->calculateTargets($user, $machine);
        $baseRest = $targets['restSeconds'];

        $nextWeight = $weight;
        $restSeconds = $baseRest;

        if ($reps > $targetReps) {
            $extraReps = $reps - $targetReps;

            if ($isAssisted) {
                // Progres na asyście = stopniowa redukcja ciężaru odciążającego.
                // Twardy limit kroku: max 5 kg oraz max 25% bieżącej asysty (z wyjątkiem końcówki <= 5 kg).
                $assistedStep = min($safeIncrement, 5.0);
                if ($weight > 10.0) {
                    $maxAllowedDrop = max(2.5, round($weight * 0.25, 1));
                    $assistedStep = min($assistedStep, $maxAllowedDrop);
                }

                $steps = $extraReps >= 5 ? 2 : 1;
                $rawDrop = $steps * $assistedStep;

                if ($weight > 10.0) {
                    $rawDrop = min($rawDrop, 5.0);
                }

                $rawNextWeight = $weight - $rawDrop;
                $nextWeight = max(0.0, round($rawNextWeight, 2));
                $actualDelta = round($weight - $nextWeight, 2);

                if ($actualDelta <= 0.0) {
                    $message = sprintf(
                        'Zapas powtórzeń (%d/%d) przy 0.0 kg asysty. Utrzymaj pełny ciężar ciała.',
                        $reps,
                        $targetReps
                    );
                } else {
                    $message = sprintf(
                        'Zapas powtórzeń (+%d powt.: %d/%d). Zmniejszamy asystę o %.1f kg → %.1f kg (większy realny ciężar).',
                        $extraReps,
                        $reps,
                        $targetReps,
                        $actualDelta,
                        $nextWeight
                    );
                }
            } elseif ($isPureBodyweight) {
                // Przy masie własnej (0 kg dodatku) nie narzucamy automatycznego dokładania ciężaru.
                $nextWeight = 0.0;
                $message = $extraReps >= 5
                    ? sprintf(
                        'Duży zapas (+%d powt.: %d/%d). Trzymaj masę ciała (0.0 kg) i celuj w wyższy pułap powtórzeń lub opcjonalne dociążenie.',
                        $extraReps,
                        $reps,
                        $targetReps
                    )
                    : sprintf(
                        'Zapas powtórzeń (+%d powt.: %d/%d). Na masie ciała buduj progres powtórzeniami.',
                        $extraReps,
                        $reps,
                        $targetReps
                    );
            } else {
                if ($extraReps <= 2) {
                    $nextWeight = round($weight + $safeIncrement, 2);
                    $message = sprintf(
                        'Lekki zapas (+%d powt.: %d/%d). Dokładamy minimalny krok +%.1f kg → %.1f kg.',
                        $extraReps,
                        $reps,
                        $targetReps,
                        $safeIncrement,
                        $nextWeight
                    );
                } else {
                    $baseSteps = match (true) {
                        $extraReps >= 5 => 3,
                        default => 2,
                    };

                    $maxSteps = match (true) {
                        $isCutOrTone => 2,
                        $isStrength => 2,
                        default => 3,
                    };

                    $stepsToAdd = min($baseSteps, $maxSteps);
                    $rawNextWeight = $weight + ($stepsToAdd * $safeIncrement);

                    $estimated1Rm = $weight * (1 + ($reps / 30));
                    $maxSafeRatio = match (true) {
                        $isCutOrTone => $isCompound ? 0.80 : 0.75,
                        $isStrength => $isCompound ? 0.85 : 0.78,
                        default => $isCompound ? 0.85 : 0.80,
                    };

                    $safeCap = $estimated1Rm * $maxSafeRatio;
                    $cappedWeight = min($rawNextWeight, max($weight + $safeIncrement, $safeCap));

                    $nextWeight = round($cappedWeight / $safeIncrement) * $safeIncrement;
                    if ($nextWeight <= $weight) {
                        $nextWeight = $weight + $safeIncrement;
                    }
                    $nextWeight = round($nextWeight, 2);

                    $message = sprintf(
                        'Duży zapas (+%d powt.: %d/%d). Przeliczamy obciążenie na %.1f kg (krok: %.1f kg).',
                        $extraReps,
                        $reps,
                        $targetReps,
                        $nextWeight,
                        $safeIncrement
                    );
                }
            }
        } elseif ($reps === $targetReps) {
            $nextWeight = round($weight, 2);
            $restSeconds = $baseRest;
            $message = $isAssisted
                ? sprintf(
                    'Cel osiągnięty (%d/%d). Zostań przy asyście %.1f kg, utrwal ten wynik i zregeneruj siły.',
                    $reps,
                    $targetReps,
                    $nextWeight
                )
                : sprintf(
                    'Cel osiągnięty (%d/%d). Zostań przy %.1f kg, utrwal ten wynik i zregeneruj siły.',
                    $reps,
                    $targetReps,
                    $nextWeight
                );
        } else {
            $shortfall = $targetReps - $reps;
            if ($shortfall <= 2) {
                $nextWeight = round($weight, 2);
                $restSeconds = $baseRest + 30;
                $message = $isAssisted
                    ? sprintf(
                        'Ciężka walka (%d/%d). Dorzucamy ekstra 30s oddechu. Zostań przy asyście %.1f kg i spróbuj dociągnąć.',
                        $reps,
                        $targetReps,
                        $weight
                    )
                    : sprintf(
                        'Ciężka walka (%d/%d). Dorzucamy ekstra 30s oddechu. Zostań przy %.1f kg i spróbuj dociągnąć.',
                        $reps,
                        $targetReps,
                        $weight
                    );
            } else {
                $restSeconds = $baseRest + 15;

                if ($isAssisted) {
                    $assistedStep = min($safeIncrement, 5.0);
                    $rawNextWeight = $weight + $assistedStep;
                    if ($userBodyWeight !== null && $userBodyWeight > 0) {
                        $maxAssistance = max(0.0, round($userBodyWeight - $assistedStep, 2));
                        $rawNextWeight = min($rawNextWeight, $maxAssistance);
                    }
                    $nextWeight = max(0.0, round($rawNextWeight, 2));
                    $message = sprintf(
                        'Spadek mocy. Zwiększamy asystę do %.1f kg i dajemy chwilę na złapanie oddechu.',
                        $nextWeight
                    );
                } elseif ($isPureBodyweight) {
                    $nextWeight = 0.0;
                    $message = 'Spadek mocy. Zostań przy masie ciała (0.0 kg) i daj chwilę na złapanie oddechu.';
                } else {
                    $nextWeight = max(0.0, round($weight - $safeIncrement, 2));
                    $message = sprintf(
                        'Spadek mocy. Zmniejszamy ciężar do %.1f kg i dajemy chwilę na złapanie oddechu.',
                        $nextWeight
                    );
                }
            }
        }

        return [
            'next_weight' => $nextWeight,
            'rest_seconds' => $restSeconds,
            'message' => $message,
        ];
    }

    private function resolveEffectiveIncrement(User $user, Machine $machine, float $currentWeightKg): float
    {
        $nameLower = mb_strtolower((string) ($machine->getName() ?? ''));
        $categoryLower = mb_strtolower((string) (method_exists($machine, 'getCategory') ? ($machine->getCategory() ?? '') : ''));
        $haystack = $nameLower . ' ' . $categoryLower;

        $isAssisted = $machine->getLoadType() === Machine::LOAD_ASSISTED;

        $isPlateLoaded = false;
        $plateKeywords = ['sztang', 'barbell', 'gryf', 'krążk', 'krazk', 'talerz', 'plate', 'smith'];
        foreach ($plateKeywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                $isPlateLoaded = true;
                break;
            }
        }

        // 1. Priorytet: indywidualny krok wyuczony lub ustawiony dla tego użytkownika na tej maszynie
        $userSteps = method_exists($user, 'getExerciseIncrementSteps')
            ? $user->getExerciseIncrementSteps()
            : [];
        $machineKey = (string) $machine->getId();

        if (isset($userSteps[$machineKey]) && (float) $userSteps[$machineKey] > 0) {
            $learnedStep = (float) $userSteps[$machineKey];
            if ($isAssisted) {
                if ($learnedStep <= 5.0) {
                    return $learnedStep;
                }
            } elseif (!$isPlateLoaded || $learnedStep <= 5.0) {
                return $learnedStep;
            }
        }

        // 2. Hantle (system EU 2.0 kg vs US 2.5 kg)
        if (str_contains($haystack, 'hantl') || str_contains($haystack, 'dumbbell')) {
            $system = method_exists($machine, 'getDumbbellStepSystem') && $machine->getDumbbellStepSystem()
                ? (string) $machine->getDumbbellStepSystem()
                : 'us_2_5kg';

            return $system === 'eu_2kg' ? 2.0 : 2.5;
        }

        // 3. Krążki / sztanga / wolny ciężar ładowany talerzami (para 1.25 kg = 2.5 kg)
        if ($isPlateLoaded) {
            return (float) ($machine->getIncrementStep() > 0 ? $machine->getIncrementStep() : 2.5);
        }

        // 4. Wyciągi i bramy (częste przełożenie 2:1 lub dokładki +2.5 kg)
        $cableKeywords = ['bram', 'wyciąg', 'wyciag', 'link', 'cable', 'crossover', 'pulley'];
        foreach ($cableKeywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return 2.5;
            }
        }

        // 5. Maszyny ze stosem (selectorized)
        $configuredStep = (float) ($machine->getIncrementStep() ?? 0);
        if ($configuredStep > 0 && $configuredStep !== 2.5) {
            return $isAssisted ? min($configuredStep, 5.0) : $configuredStep;
        }

        $smallStackKeywords = [
            'biceps',
            'triceps',
            'bark',
            'wznos',
            'odwodz',
            'przywodz',
            'prostowanie nóg',
            'prostowanie nog',
            'uginanie nóg',
            'uginanie nog',
            'brzuch',
        ];
        foreach ($smallStackKeywords as $keyword) {
            if (str_contains($haystack, $keyword)) {
                return $currentWeightKg > 0 && $currentWeightKg <= 20.0 ? 2.5 : 5.0;
            }
        }

        return 5.0;
    }
}
