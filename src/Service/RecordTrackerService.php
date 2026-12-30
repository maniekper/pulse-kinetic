<?php

namespace App\Service;

use App\Entity\MachineRecord;
use App\Entity\WorkoutSet;
use Doctrine\ORM\EntityManagerInterface;

class RecordTrackerService
{
    public function __construct(
        private EntityManagerInterface $em,
        private LoadCalculatorService $loadCalculator,
    ) {}

    public function checkAndSaveRecord(WorkoutSet $set): ?MachineRecord
    {
        $user = $set->getWorkoutSession()->getUser();
        $machine = $set->getMachine();

        if (!$user || !$machine) {
            return null;
        }

        $userBodyWeight = (method_exists($user, 'getWeight') && $user->getWeight())
            ? (float) $user->getWeight()
            : null;

        $effectiveWeight = round(
            $this->loadCalculator->calculateEffectiveWeight(
                $machine,
                (float) $set->getWeight(),
                $userBodyWeight
            ),
            2
        );

        $reps = (int) $set->getReps();
        if ($effectiveWeight <= 0.0 || $reps <= 0) {
            return null;
        }

        $recordRepo = $this->em->getRepository(MachineRecord::class);
        $record = $recordRepo->findOneBy([
            'user' => $user,
            'machine' => $machine,
        ]);

        $isNewRecord = false;

        if (!$record) {
            $record = new MachineRecord();
            $record->setUser($user);
            $record->setMachine($machine);
            $record->setMaxWeight($effectiveWeight);
            $record->setMaxRepsAtMaxWeight($reps);
            $record->setAchievedAt(new \DateTime());
            $isNewRecord = true;
        } else {
            $currentMax = (float) $record->getMaxWeight();
            $currentReps = (int) $record->getMaxRepsAtMaxWeight();

            if ($effectiveWeight > $currentMax || ($effectiveWeight == $currentMax && $reps > $currentReps)) {
                $record->setMaxWeight($effectiveWeight);
                $record->setMaxRepsAtMaxWeight($reps);
                $record->setAchievedAt(new \DateTime());
                $isNewRecord = true;
            }
        }

        if ($isNewRecord) {
            $this->em->persist($record);
            $this->em->flush();
            return $record;
        }

        return null;
    }
}
