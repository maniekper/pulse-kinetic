<?php

namespace App\DataFixtures;

use App\Data\MachineCatalog;
use App\Entity\Machine;
use App\Entity\Muscle;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class MachineFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $muscleRepo = $manager->getRepository(Muscle::class);
        $muscleEntities = [];

        foreach (MachineCatalog::getMuscles() as $name) {
            $muscle = $muscleRepo->findOneBy(['name' => $name]);
            if (!$muscle) {
                $muscle = new Muscle();
                $muscle->setName($name);
                $manager->persist($muscle);
            }
            $muscleEntities[$name] = $muscle;
        }

        $machineRepo = $manager->getRepository(Machine::class);

        foreach (MachineCatalog::getMachines() as $data) {
            if ($machineRepo->findOneBy(['name' => $data['name']])) {
                continue;
            }

            $machine = new Machine();
            $prefix = (string) ($data['image_prefix'] ?? 'default_machine');

            $machine
                ->setName((string) $data['name'])
                ->setDescription((string) ($data['description'] ?? ''))
                ->setTips((string) ($data['tips'] ?? ''))
                ->setImageStart($prefix . '_start.jpg')
                ->setImageEnd($prefix . '_end.jpg')
                ->setCategory((string) ($data['category'] ?? 'Maszyny'))
                ->setMechanicType((string) $data['mechanicType'])
                ->setMovementPattern((string) ($data['movementPattern'] ?? 'other'))
                ->setLoadType((string) ($data['loadType'] ?? Machine::LOAD_STANDARD))
                ->setIncrementStep((float) ($data['incrementStep'] ?? 2.5));

            if (isset($data['primary']) && isset($muscleEntities[$data['primary']])) {
                $machine->addPrimaryMuscle($muscleEntities[$data['primary']]);
            }

            foreach (($data['secondary'] ?? []) as $secMuscle) {
                if (isset($muscleEntities[$secMuscle])) {
                    $machine->addSecondaryMuscle($muscleEntities[$secMuscle]);
                }
            }

            $manager->persist($machine);
        }

        $manager->flush();
    }
}
