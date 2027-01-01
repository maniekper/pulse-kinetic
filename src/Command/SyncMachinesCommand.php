<?php

namespace App\Command;

use App\Data\MachineCatalog;
use App\Entity\Machine;
use App\Entity\Muscle;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:machines:sync',
    description: 'Bezpiecznie synchronizuje maszyny i ćwiczenia z MachineCatalog (upsert bez usuwania użytkowników i historii).',
)]
class SyncMachinesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Tylko podgląd zmian bez zapisu do bazy')
            ->addOption('create-missing', null, InputOption::VALUE_NONE, 'Dopisz brakujące ćwiczenia z katalogu')
            ->addOption('sync-content', null, InputOption::VALUE_NONE, 'Aktualizuj także opisy, wskazówki i nazwy obrazów');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');
        $createMissing = (bool) $input->getOption('create-missing');
        $syncContent = (bool) $input->getOption('sync-content');

        $machineRepo = $this->em->getRepository(Machine::class);
        $muscleRepo = $this->em->getRepository(Muscle::class);

        $muscleCache = [];
        foreach ($muscleRepo->findAll() as $muscle) {
            $muscleCache[$muscle->getName()] = $muscle;
        }

        $updated = 0;
        $created = 0;

        foreach (MachineCatalog::getMachines() as $data) {
            $name = (string) $data['name'];
            $machine = $machineRepo->findOneBy(['name' => $name]);
            $prefix = (string) ($data['image_prefix'] ?? 'default_machine');

            if (!$machine) {
                if (!$createMissing) {
                    continue;
                }

                $machine = new Machine();
                $machine
                    ->setName($name)
                    ->setDescription((string) ($data['description'] ?? ''))
                    ->setTips((string) ($data['tips'] ?? ''))
                    ->setImageStart($prefix . '_start.jpg')
                    ->setImageEnd($prefix . '_end.jpg')
                    ->setCategory((string) ($data['category'] ?? 'Maszyny'))
                    ->setMechanicType((string) $data['mechanicType'])
                    ->setMovementPattern((string) ($data['movementPattern'] ?? 'other'))
                    ->setLoadType((string) ($data['loadType'] ?? Machine::LOAD_STANDARD))
                    ->setIncrementStep((float) ($data['incrementStep'] ?? 2.5));

                $this->syncMuscles($machine, $data, $muscleCache, $dryRun);

                $io->text(sprintf('[create] %s (loadType=%s)', $name, $machine->getLoadType()));
                if (!$dryRun) {
                    $this->em->persist($machine);
                }
                $created++;
                continue;
            }

            $changed = false;

            $targetLoadType = (string) ($data['loadType'] ?? Machine::LOAD_STANDARD);
            if ($machine->getLoadType() !== $targetLoadType) {
                $io->text(sprintf('[loadType] %s: %s -> %s', $name, $machine->getLoadType(), $targetLoadType));
                if (!$dryRun) {
                    $machine->setLoadType($targetLoadType);
                }
                $changed = true;
            }

            $targetStep = (float) ($data['incrementStep'] ?? 2.5);
            if ((float) $machine->getIncrementStep() !== $targetStep) {
                $io->text(sprintf('[step] %s: %s -> %s', $name, (string) $machine->getIncrementStep(), (string) $targetStep));
                if (!$dryRun) {
                    $machine->setIncrementStep($targetStep);
                }
                $changed = true;
            }

            if (isset($data['category']) && $machine->getCategory() !== $data['category']) {
                if (!$dryRun) {
                    $machine->setCategory((string) $data['category']);
                }
                $changed = true;
            }

            if (isset($data['mechanicType']) && $machine->getMechanicType() !== $data['mechanicType']) {
                if (!$dryRun) {
                    $machine->setMechanicType((string) $data['mechanicType']);
                }
                $changed = true;
            }

            if (isset($data['movementPattern']) && $machine->getMovementPattern() !== $data['movementPattern']) {
                if (!$dryRun) {
                    $machine->setMovementPattern((string) $data['movementPattern']);
                }
                $changed = true;
            }

            if ($syncContent) {
                $targetDesc = (string) ($data['description'] ?? '');
                if ($machine->getDescription() !== $targetDesc) {
                    if (!$dryRun) {
                        $machine->setDescription($targetDesc);
                    }
                    $changed = true;
                }

                $targetTips = (string) ($data['tips'] ?? '');
                if ($machine->getTips() !== $targetTips) {
                    if (!$dryRun) {
                        $machine->setTips($targetTips);
                    }
                    $changed = true;
                }

                $targetStart = $prefix . '_start.jpg';
                $targetEnd = $prefix . '_end.jpg';
                if ($machine->getImageStart() !== $targetStart || $machine->getImageEnd() !== $targetEnd) {
                    if (!$dryRun) {
                        $machine->setImageStart($targetStart)->setImageEnd($targetEnd);
                    }
                    $changed = true;
                }
            }

            if ($changed) {
                $updated++;
            }
        }

        if (!$dryRun && ($updated > 0 || $created > 0)) {
            $this->em->flush();
        }

        $io->success(sprintf(
            '%s: zaktualizowano %d, utworzono %d.',
            $dryRun ? 'DRY-RUN' : 'GOTOWE',
            $updated,
            $created
        ));

        return Command::SUCCESS;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, Muscle> $muscleCache
     */
    private function syncMuscles(Machine $machine, array $data, array &$muscleCache, bool $dryRun): void
    {
        $primaryName = $data['primary'] ?? null;
        if (is_string($primaryName) && $primaryName !== '') {
            $muscle = $this->resolveMuscle($primaryName, $muscleCache, $dryRun);
            if ($muscle && !$dryRun) {
                $machine->addPrimaryMuscle($muscle);
            }
        }

        foreach (($data['secondary'] ?? []) as $secName) {
            if (!is_string($secName) || $secName === '') {
                continue;
            }
            $muscle = $this->resolveMuscle($secName, $muscleCache, $dryRun);
            if ($muscle && !$dryRun) {
                $machine->addSecondaryMuscle($muscle);
            }
        }
    }

    /**
     * @param array<string, Muscle> $muscleCache
     */
    private function resolveMuscle(string $name, array &$muscleCache, bool $dryRun): ?Muscle
    {
        if (isset($muscleCache[$name])) {
            return $muscleCache[$name];
        }

        if ($dryRun) {
            return null;
        }

        $muscle = new Muscle();
        $muscle->setName($name);
        $this->em->persist($muscle);
        $muscleCache[$name] = $muscle;

        return $muscle;
    }
}
