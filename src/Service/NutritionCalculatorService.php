<?php

namespace App\Service;

use App\Entity\User;

class NutritionCalculatorService
{
    public function calculate(User $user): ?array
    {
        $weight = (float) ($user->getWeight() ?? 0);
        $height = (float) ($user->getHeight() ?? 0);
        $age = (int) ($user->getAge() ?? 0);

        if ($weight <= 0 || $height <= 0 || $age <= 0) {
            return null;
        }

        $gender = mb_strtolower((string) ($user->getGender() ?? 'male'));
        $isFemale = in_array($gender, ['female', 'kobieta', 'f', 'k'], true);
        $minCaloriesFloor = $isFemale ? 1200 : 1500;

        // 1. BMR (wzór Mifflina-St Jeora)
        $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age) + ($isFemale ? -161 : 5);

        // 2. Współczynnik aktywności (domyślnie umiarkowany: 1.55)
        $pal = method_exists($user, 'getActivityLevel') && $user->getActivityLevel()
            ? (float) $user->getActivityLevel()
            : 1.55;

        $tdee = (int) round($bmr * $pal);

        // 3. Cel wagi i bezpieczne tempo tygodniowe (% masy ciała)
        $targetWeight = method_exists($user, 'getTargetWeight') ? $user->getTargetWeight() : null;
        $weightDiff = null;
        $safeWeeklyLossKg = null;
        $safeWeeklyGainKg = null;
        $estimatedWeeksMin = null;
        $estimatedWeeksMax = null;
        $safetyLevel = 'safe'; // safe | caution | warning
        $safetyWarning = null;

        if ($targetWeight !== null && $targetWeight > 0) {
            $weightDiff = round($targetWeight - $weight, 1);
            $absDiff = abs($weightDiff);

            $safeWeeklyLossKg = round(min(1.0, max(0.35, $weight * 0.007)), 2);
            $safeWeeklyGainKg = round(min(0.5, max(0.15, $weight * 0.0035)), 2);

            if ($absDiff > 0.1) {
                if ($weightDiff < 0) {
                    $slowRate = max(0.25, $weight * 0.005);
                    $fastRate = min(0.9, max($slowRate + 0.1, $weight * 0.0085));
                    $estimatedWeeksMax = (int) ceil($absDiff / $slowRate);
                    $estimatedWeeksMin = (int) ceil($absDiff / $fastRate);

                    $pctOfBody = ($absDiff / $weight) * 100;
                    if ($pctOfBody >= 20) {
                        $safetyLevel = 'caution';
                        $safetyWarning = 'Duży dystans do celu — rozbij go na etapy (np. co 5–8 kg) i co 2–3 tygodnie weryfikuj TDEE.';
                    }
                } else {
                    $slowRate = max(0.15, $weight * 0.0025);
                    $fastRate = min(0.5, max($slowRate + 0.1, $weight * 0.005));
                    $estimatedWeeksMax = (int) ceil($absDiff / $slowRate);
                    $estimatedWeeksMin = (int) ceil($absDiff / $fastRate);
                }
            }
        }

        // 4. Korekta kaloryczna pod cel operacyjny + cel wagi
        $goalName = $user->getCurrentGoal() ? mb_strtolower($user->getCurrentGoal()->getName()) : '';
        $isCutGoal = str_contains($goalName, 'redukc') || str_contains($goalName, 'odchudz') || str_contains($goalName, 'cięc') || str_contains($goalName, 'cut');
        $isBulkGoal = str_contains($goalName, 'mas') || str_contains($goalName, 'hipertrof') || str_contains($goalName, 'bulk');
        $isStrengthGoal = str_contains($goalName, 'sił');

        $rawTargetCalories = $tdee;

        if ($isCutGoal) {
            $rawTargetCalories = $tdee - 500;
            $proteinPerKg = 2.0;
            $fatPerKg = 0.8;
            $goalLabel = 'Redukcja (~ -500 kcal)';
        } elseif ($isBulkGoal) {
            $rawTargetCalories = $tdee + 250;
            $proteinPerKg = 1.8;
            $fatPerKg = 0.9;
            $goalLabel = 'Nadwyżka (~ +250 kcal)';
        } elseif ($weightDiff !== null && $weightDiff <= -1.0 && !$isStrengthGoal) {
            $rawTargetCalories = $tdee - 500;
            $proteinPerKg = 2.0;
            $fatPerKg = 0.8;
            $goalLabel = 'Redukcja pod cel wagi (~ -500 kcal)';
        } elseif ($weightDiff !== null && $weightDiff >= 1.0 && !$isStrengthGoal) {
            $rawTargetCalories = $tdee + 250;
            $proteinPerKg = 1.8;
            $fatPerKg = 0.9;
            $goalLabel = 'Nadwyżka pod cel wagi (~ +250 kcal)';
        } elseif ($isStrengthGoal) {
            if ($weightDiff !== null && $weightDiff <= -2.0) {
                $rawTargetCalories = $tdee - 300;
                $proteinPerKg = 2.0;
                $fatPerKg = 0.85;
                $goalLabel = 'Siła + lekki deficyt (~ -300 kcal)';
            } else {
                $rawTargetCalories = $tdee + 150;
                $proteinPerKg = 1.9;
                $fatPerKg = 0.9;
                $goalLabel = 'Siła (~ +150 kcal)';
            }
        } else {
            $proteinPerKg = 1.8;
            $fatPerKg = 0.9;
            $goalLabel = 'Utrzymanie (Zero kcal)';
        }

        // Strażnik dolnego progu kalorycznego
        $targetCalories = max($minCaloriesFloor, (int) $rawTargetCalories);
        if ($rawTargetCalories < $minCaloriesFloor) {
            $safetyLevel = 'warning';
            $safetyWarning = sprintf(
                'Wyliczony deficyt schodzi poniżej bezpiecznego progu (%d kcal). Zastosowano limit %d kcal — rozważ zwiększenie ruchu lub wolniejsze tempo.',
                $minCaloriesFloor,
                $minCaloriesFloor
            );
        } elseif (($tdee - $targetCalories) > 900) {
            $safetyLevel = 'warning';
            $safetyWarning = 'Deficyt przekracza 900 kcal/dobę — rośnie ryzyko spadku siły, regeneracji i efektu jo-jo.';
        }

        // 5. Makroskładniki (g)
        $proteinGrams = (int) round($weight * $proteinPerKg);
        $fatGrams = (int) round($weight * $fatPerKg);
        $remainingCalories = $targetCalories - ($proteinGrams * 4) - ($fatGrams * 9);
        $carbsGrams = max(0, (int) round($remainingCalories / 4));

        // 6. Zakres prawidłowej wagi wg BMI (18.5 - 24.9)
        $heightM = $height / 100;
        $minIdealWeight = round(18.5 * $heightM * $heightM, 1);
        $maxIdealWeight = round(24.9 * $heightM * $heightM, 1);

        // 7. Szacowane zapotrzebowanie na wodę (l)
        $waterLiters = round($weight * 0.033, 1);

        return [
            'bmr' => (int) round($bmr),
            'tdee' => $tdee,
            'targetCalories' => $targetCalories,
            'goalLabel' => $goalLabel,
            'protein' => $proteinGrams,
            'fat' => $fatGrams,
            'carbs' => $carbsGrams,
            'minIdealWeight' => $minIdealWeight,
            'maxIdealWeight' => $maxIdealWeight,
            'waterLiters' => $waterLiters,
            'pal' => $pal,
            'targetWeight' => $targetWeight,
            'weightDiff' => $weightDiff,
            'safeWeeklyLossKg' => $safeWeeklyLossKg,
            'safeWeeklyGainKg' => $safeWeeklyGainKg,
            'estimatedWeeksMin' => $estimatedWeeksMin,
            'estimatedWeeksMax' => $estimatedWeeksMax,
            'safetyLevel' => $safetyLevel,
            'safetyWarning' => $safetyWarning,
        ];
    }
}
