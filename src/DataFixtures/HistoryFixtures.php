<?php

namespace App\DataFixtures;

use App\Entity\Machine;
use App\Entity\User;
use App\Entity\WorkoutExercise;
use App\Entity\WorkoutPlan;
use App\Entity\WorkoutSession;
use App\Entity\WorkoutSet;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class HistoryFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        // Celowo wyłączone — nie uruchamiać w środowiskach produkcyjnych.
        return;

        $user = $manager->getRepository(User::class)->findOneBy(['email' => 'test@pulsekinetic.com']);
        if (!$user) {
            return;
        }

        $plan = $manager->getRepository(WorkoutPlan::class)->findOneBy(['user' => $user]);
        if (!$plan) {
            $plan = new WorkoutPlan();
            $plan->setName('Protokół Siłowy (Auto-Gen)');
            $plan->setUser($user);

            $machines = $manager->getRepository(Machine::class)->findAll();
            for ($i = 0; $i < 4; $i++) {
                if (!isset($machines[$i])) {
                    continue;
                }

                $exercise = new WorkoutExercise();
                $exercise->setMachine($machines[$i]);
                $exercise->setDayNumber(1);
                $exercise->setSets(4);
                $exercise->setReps('8-12');

                $plan->addWorkoutExercise($exercise);
                $manager->persist($exercise);
            }

            $manager->persist($plan);
            $manager->flush();
        }

        $daysAgo = [2, 4, 5, 7, 9, 12, 14, 16, 21, 28];

        foreach ($daysAgo as $days) {
            $createdAt = (new \DateTimeImmutable())->modify("-{$days} days");
            $endedAt = $createdAt->modify('+75 minutes');

            $session = new WorkoutSession();
            $session->setUser($user);
            $session->setStartedAt($createdAt);
            $session->setEndedAt($endedAt);

            $totalTonnage = 0;

            foreach ($plan->getWorkoutExercises() as $workoutExercise) {
                $setsCount = random_int(3, 4);

                for ($i = 1; $i <= $setsCount; $i++) {
                    $reps = random_int(8, 12);
                    $weight = random_int(60, 140);

                    $set = new WorkoutSet();
                    $set->setWorkoutSession($session);
                    $set->setMachine($workoutExercise->getMachine());
                    $set->setSetNumber($i);
                    $set->setReps($reps);
                    $set->setWeight($weight);
                    $set->setIsCompleted(true);
                    $set->setLoggedAt($createdAt);

                    $totalTonnage += ($reps * $weight);
                    $manager->persist($set);
                }
            }

            $session->setTotalTonnage($totalTonnage);
            $manager->persist($session);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            MachineFixtures::class,
            AppFixtures::class,
        ];
    }
}
