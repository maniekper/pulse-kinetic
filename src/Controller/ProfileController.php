<?php

namespace App\Controller;

use App\Entity\Machine;
use App\Entity\User;
use App\Entity\WorkoutPlan;
use App\Repository\GoalRepository;
use App\Service\NutritionCalculatorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    public function index(
        GoalRepository $goalRepository,
        NutritionCalculatorService $nutritionCalculator
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('profile/index.html.twig', [
            'goals' => $goalRepository->findAll(),
            'bannedMachines' => $user->getBannedMachines(),
            'nutrition' => $nutritionCalculator->calculate($user),
        ]);
    }

    #[Route('/profile/identity', name: 'app_profile_update_identity', methods: ['POST'])]
    public function updateIdentity(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('profile_identity_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa.');
            return $this->redirectToRoute('app_profile');
        }

        $name = trim((string) $request->request->get('name', ''));
        if ($name === '') {
            $this->addFlash('error', 'Imię / pseudonim nie może być puste.');
            return $this->redirectToRoute('app_profile');
        }

        $age = max(0, (int) $request->request->get('age', 0));
        $weight = max(0.0, (float) str_replace(',', '.', (string) $request->request->get('weight', '0')));
        $height = max(0.0, (float) str_replace(',', '.', (string) $request->request->get('height', '0')));

        $targetWeightRaw = trim((string) $request->request->get('target_weight', ''));
        $targetWeight = null;
        if ($targetWeightRaw !== '') {
            $parsedTarget = (float) str_replace(',', '.', $targetWeightRaw);
            if ($parsedTarget < 35.0 || $parsedTarget > 250.0) {
                $this->addFlash('error', 'Waga docelowa powinna mieścić się w zakresie 35–250 kg.');
                return $this->redirectToRoute('app_profile');
            }
            $targetWeight = round($parsedTarget, 1);
        }

        $user->setName($name);
        $user->setAge($age);
        $user->setWeight($weight);
        $user->setHeight($height);

        if (method_exists($user, 'setTargetWeight')) {
            $user->setTargetWeight($targetWeight);
        }

        if ($request->request->has('gender')) {
            $user->setGender((string) $request->request->get('gender'));
        }

        $entityManager->flush();
        $this->addFlash('success', 'Zaktualizowano biometrię, parametry oraz dane identyfikacyjne.');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/goal', name: 'app_profile_update_goal', methods: ['POST'])]
    public function updateGoal(
        Request $request,
        GoalRepository $goalRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('profile_goal_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa.');
            return $this->redirectToRoute('app_profile');
        }

        $goalId = $request->request->get('goal_id');
        $newGoal = $goalId ? $goalRepository->find($goalId) : null;

        if (!$newGoal) {
            $this->addFlash('error', 'Nie wybrano prawidłowego celu operacyjnego.');
            return $this->redirectToRoute('app_profile');
        }

        $user->setCurrentGoal($newGoal);
        $goalName = $newGoal->getName();

        $plans = $entityManager->getRepository(WorkoutPlan::class)->findBy(['user' => $user]);
        foreach ($plans as $plan) {
            $plan->setName('Plan: ' . $goalName . ' (Zaktualizowano)');

            foreach ($plan->getWorkoutExercises() as $exercise) {
                $machine = $exercise->getMachine();
                $isCompound = $machine ? ($machine->getMechanicType() === 'compound') : false;

                $minReps = $isCompound ? $newGoal->getBaseCompoundRepsMin() : $newGoal->getBaseIsolationRepsMin();
                $maxReps = $isCompound ? $newGoal->getBaseCompoundRepsMax() : $newGoal->getBaseIsolationRepsMax();

                $exercise->setSets($isCompound ? 4 : 3);
                $exercise->setReps($minReps . '-' . $maxReps);
            }
        }

        $entityManager->flush();
        $this->addFlash('success', 'Zaktualizowano dyrektywę systemu oraz parametry istniejących planów.');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/unban/{id}', name: 'app_profile_unban', methods: ['POST'])]
    public function unbanMachine(Machine $machine, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if ($user instanceof User) {
            $user->removeBannedMachine($machine);
            $em->flush();
            $this->addFlash('success', 'Maszyna przywrócona. Będzie ponownie brana pod uwagę przez generator.');
        }

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/delete', name: 'app_profile_delete', methods: ['POST'])]
    public function deleteAccount(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher,
        TokenStorageInterface $tokenStorage
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('delete_account_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa.');
            return $this->redirectToRoute('app_profile');
        }

        $password = (string) $request->request->get('confirm_password', '');
        if (!$passwordHasher->isPasswordValid($user, $password)) {
            $this->addFlash('error', 'Nieprawidłowe hasło. Konto nie zostało usunięte.');
            return $this->redirectToRoute('app_profile');
        }

        $tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        $em->remove($user);
        $em->flush();

        $this->addFlash('success', 'Twoje konto oraz wszystkie dane treningowe zostały trwale usunięte.');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/profile/equipment-weights', name: 'app_profile_equipment_weights', methods: ['POST'])]
    public function updateEquipmentWeights(Request $request, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $token = (string) $request->request->get('_csrf_token', '');
        if (!$this->isCsrfTokenValid('profile_equipment_weights', $token)) {
            $this->addFlash('error', 'Nieprawidłowy token CSRF.');
            return $this->redirectToRoute('app_profile');
        }

        $platesRaw = $request->request->all('plates');
        $dumbbellsRaw = $request->request->all('dumbbells');

        if (method_exists($user, 'setAvailablePlates')) {
            $user->setAvailablePlates(is_array($platesRaw) ? $platesRaw : []);
        }
        if (method_exists($user, 'setAvailableDumbbells')) {
            $user->setAvailableDumbbells(is_array($dumbbellsRaw) ? $dumbbellsRaw : []);
        }

        $em->flush();
        $this->addFlash('success', 'Zapisano dostępne ciężary krążków i hantli.');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/change-password', name: 'app_profile_change_password', methods: ['POST'])]
    public function changePassword(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('change_password_' . $user->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Nieprawidłowy token bezpieczeństwa.');
            return $this->redirectToRoute('app_profile');
        }

        $currentPassword = (string) $request->request->get('current_password', '');
        $newPassword = (string) $request->request->get('new_password', '');
        $confirmPassword = (string) $request->request->get('confirm_new_password', '');

        if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
            $this->addFlash('error', 'Obecne hasło jest nieprawidłowe.');
            return $this->redirectToRoute('app_profile');
        }

        if (mb_strlen($newPassword) < 8) {
            $this->addFlash('error', 'Nowe hasło musi mieć co najmniej 8 znaków.');
            return $this->redirectToRoute('app_profile');
        }

        if ($newPassword !== $confirmPassword) {
            $this->addFlash('error', 'Nowe hasła nie są identyczne.');
            return $this->redirectToRoute('app_profile');
        }

        $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
        $em->flush();

        $this->addFlash('success', 'Hasło zostało pomyślnie zmienione.');

        return $this->redirectToRoute('app_profile');
    }
}
