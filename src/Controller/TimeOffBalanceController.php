<?php

namespace App\Controller;

use App\Entity\TimeOffBalance;
use App\Repository\TimeOffBalanceRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/time-off-balance', name: 'time_off_balance_')]
#[IsGranted(Permission::TIMEOFF_APPROVE)]
class TimeOffBalanceController extends AbstractController
{
    /**
     * Liste des soldes de congés
     */
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(
        Request $request,
        TimeOffBalanceRepository $balanceRepo,
        UserRepository $userRepo
    ): Response {
        $year = $request->query->getInt('year', (int) date('Y'));

        // Récupérer tous les utilisateurs actifs
        $users = $userRepo->findBy(['isActive' => true], ['nom' => 'ASC']);

        // Récupérer tous les soldes pour l'année
        $balancesByUser = $balanceRepo->findGroupedByUser($year);

        // Types de congés standards
        $types = ['CP', 'RTT', 'Récupération', 'Ancienneté'];

        // Années disponibles : fusionner les années en DB + année courante + année sélectionnée + année suivante
        $currentYear = (int) date('Y');
        $dbYears = $balanceRepo->findDistinctYears();
        $availableYears = array_unique(array_merge($dbYears, [$currentYear, $currentYear + 1, $year]));
        sort($availableYears);

        return $this->render('time_off_balance/index.html.twig', [
            'year' => $year,
            'years' => $availableYears,
            'users' => $users,
            'balancesByUser' => $balancesByUser,
            'types' => $types,
        ]);
    }

    /**
     * Mise à jour d'un solde
     */
    #[Route('/update', name: 'update', methods: ['POST'])]
    public function update(
        Request $request,
        EntityManagerInterface $em,
        TimeOffBalanceRepository $balanceRepo,
        UserRepository $userRepo
    ): Response {
        $userId = $request->request->getInt('user_id');
        $year = $request->request->getInt('year');
        $type = $request->request->get('type');
        $balance = $request->request->get('balance');
        $comment = $request->request->get('comment');

        $user = $userRepo->find($userId);
        if (!$user) {
            $this->addFlash('error', 'Utilisateur introuvable.');
            return $this->redirectToRoute('time_off_balance_index', ['year' => $year]);
        }

        // Vérifier si le solde existe déjà
        $balanceEntity = $balanceRepo->findOneByUserYearType($user, $year, $type);

        if (!$balanceEntity) {
            $balanceEntity = new TimeOffBalance();
            $balanceEntity->setUser($user);
            $balanceEntity->setYear($year);
            $balanceEntity->setType($type);
            $em->persist($balanceEntity);
        }

        $balanceEntity->setBalance((float) $balance);
        $balanceEntity->setComment($comment);
        $balanceEntity->setUpdatedBy($this->getUser());

        $em->flush();

        $this->addFlash('success', sprintf(
            'Solde %s pour %s %s mis à jour: %.1f jours',
            $type,
            $user->getPrenom(),
            $user->getNom(),
            $balanceEntity->getBalance()
        ));

        return $this->redirectToRoute('time_off_balance_index', ['year' => $year]);
    }

    /**
     * Suppression d'un solde
     */
    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        TimeOffBalance $balance,
        EntityManagerInterface $em
    ): Response {
        $year = $balance->getYear();

        $em->remove($balance);
        $em->flush();

        $this->addFlash('success', 'Solde supprimé avec succès.');

        return $this->redirectToRoute('time_off_balance_index', ['year' => $year]);
    }

    /**
     * Initialisation des soldes pour une année (tous les utilisateurs actifs)
     */
    #[Route('/init-year', name: 'init_year', methods: ['POST'])]
    public function initYear(
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        TimeOffBalanceRepository $balanceRepo
    ): Response {
        $year = $request->request->getInt('year');
        $defaultCp = (float) $request->request->get('default_cp', 0);

        $users = $userRepo->findBy(['isActive' => true]);
        $count = 0;

        foreach ($users as $user) {
            // Vérifier si l'utilisateur a déjà un solde CP pour cette année
            $existing = $balanceRepo->findOneByUserYearType($user, $year, 'CP');

            if (!$existing) {
                $balance = new TimeOffBalance();
                $balance->setUser($user);
                $balance->setYear($year);
                $balance->setType('CP');
                $balance->setBalance($defaultCp);
                $balance->setComment('Initialisation automatique');
                $balance->setUpdatedBy($this->getUser());

                $em->persist($balance);
                $count++;
            }
        }

        $em->flush();

        $this->addFlash('success', sprintf(
            '%d solde(s) CP initialisé(s) pour l\'année %d',
            $count,
            $year
        ));

        return $this->redirectToRoute('time_off_balance_index', ['year' => $year]);
    }
}
