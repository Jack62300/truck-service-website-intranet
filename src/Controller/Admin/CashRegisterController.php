<?php

namespace App\Controller\Admin;

use App\Entity\AccountingEntry;
use App\Entity\CashClosure;
use App\Entity\CashInitialization;
use App\Entity\CashRegister;
use App\Entity\MonthlyAccountingClosure;
use App\Repository\AccountingEntryRepository;
use App\Repository\CashClosureRepository;
use App\Repository\CashInitializationRepository;
use App\Repository\CashRegisterRepository;
use App\Repository\MonthlyAccountingClosureRepository;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/admin/caisse')]
#[IsGranted(Permission::CASH_VIEW)]
class CashRegisterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CashRegisterRepository $cashRegisterRepo,
        private readonly AccountingEntryRepository $accountingEntryRepo,
        private readonly MonthlyAccountingClosureRepository $closureRepo,
        private readonly CashInitializationRepository $cashInitRepo,
        private readonly CashClosureRepository $cashClosureRepo,
        private readonly ActionLoggerService $logger,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Page principale de la caisse
     */
    #[Route('', name: 'app_admin_cash_register_index')]
    public function index(): Response
    {
        // Log page access
        $this->logger->log(
            ActionLoggerService::ACTION_VIEW,
            'Consultation de la page caisse enregistreuse'
        );

        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        // Calcule le début et fin du mois en cours
        $monthStart = new \DateTimeImmutable($today->format('Y-m-01'));
        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));

        // Récupère TOUTES les écritures du mois (pour affichage)
        $monthEntries = $this->accountingEntryRepo->findByDateRange($monthStart, $monthEnd);

        // Récupère l'initialisation si elle existe
        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;
        $entriesStartDate = $monthStart;

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            // Les écritures doivent être comptées à partir de la date d'initialisation
            // pour éviter le double comptage
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation (ou le début du mois si pas d'init)
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);

        // Le solde total = montant initial du cahier + recettes - dépenses (depuis init)
        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

        return $this->render('admin/cash_register/index.html.twig', [
            'register' => $register,
            'month_entries' => $monthEntries,
            'month_recettes' => $monthRecettes,
            'month_depenses' => $monthDepenses,
            'month_balance' => $monthBalance,
            'current_month' => $today->format('F Y'),
        ]);
    }

    /**
     * Met à jour le comptage de la caisse
     */
    #[Route('/update-counting', name: 'app_admin_cash_register_update_counting', methods: ['POST'])]
    public function updateCounting(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        // Met à jour les pièces
        if (isset($data['coins001'])) $register->setCoins001((int)$data['coins001']);
        if (isset($data['coins002'])) $register->setCoins002((int)$data['coins002']);
        if (isset($data['coins005'])) $register->setCoins005((int)$data['coins005']);
        if (isset($data['coins010'])) $register->setCoins010((int)$data['coins010']);
        if (isset($data['coins020'])) $register->setCoins020((int)$data['coins020']);
        if (isset($data['coins050'])) $register->setCoins050((int)$data['coins050']);
        if (isset($data['coins100'])) $register->setCoins100((int)$data['coins100']);
        if (isset($data['coins200'])) $register->setCoins200((int)$data['coins200']);

        // Met à jour les billets
        if (isset($data['bills005'])) $register->setBills005((int)$data['bills005']);
        if (isset($data['bills010'])) $register->setBills010((int)$data['bills010']);
        if (isset($data['bills020'])) $register->setBills020((int)$data['bills020']);
        if (isset($data['bills050'])) $register->setBills050((int)$data['bills050']);
        if (isset($data['bills100'])) $register->setBills100((int)$data['bills100']);
        if (isset($data['bills200'])) $register->setBills200((int)$data['bills200']);
        if (isset($data['bills500'])) $register->setBills500((int)$data['bills500']);

        // Calcule le total caisse
        $register->calculateTotalCash();

        // Calcule le total cahier avec l'initialisation
        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;
        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
        $entriesStartDate = new \DateTimeImmutable($today->format('Y-m-01'));

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);
        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

        $register->setTotalBook(number_format($monthBalance, 2, '.', ''));
        $register->calculateDifference();

        $this->em->persist($register);
        $this->em->flush();

        // Log la modification du comptage
        $this->logger->log(
            ActionLoggerService::ACTION_UPDATE,
            'Mise à jour du comptage de caisse',
            'CashRegister',
            $register->getId(),
            sprintf(
                'Total espèces: %s€, Total cahier: %s€, Écart: %s€',
                $register->getTotalCash(),
                $register->getTotalBook(),
                $register->getDifference()
            )
        );

        return $this->json([
            'success' => true,
            'totalCash' => $register->getTotalCash(),
            'totalBook' => $register->getTotalBook(),
            'difference' => $register->getDifference(),
            'isBalanced' => $register->isBalanced(),
        ]);
    }

    /**
     * Ajoute une écriture comptable (avec boutons rapides ou manuel)
     */
    #[Route('/add-entry', name: 'app_admin_cash_register_add_entry', methods: ['POST'])]
    public function addEntry(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validation
        if (!isset($data['label']) || !isset($data['amount']) || !isset($data['type']) || !isset($data['paymentMethod'])) {
            return $this->json(['success' => false, 'error' => 'Données manquantes'], 400);
        }

        $amount = (float)$data['amount'];
        if ($amount <= 0) {
            return $this->json(['success' => false, 'error' => 'Le montant doit être positif'], 400);
        }

        // Crée l'écriture
        $entry = new AccountingEntry();
        $entry->setEntryNumber($this->accountingEntryRepo->generateNextEntryNumber());
        $entry->setLabel($data['label']);
        $entry->setAmount(number_format($amount, 2, '.', ''));
        $entry->setType($data['type']); // 'recette' ou 'depense'
        $entry->setPaymentMethod($data['paymentMethod']);
        $entry->setCreatedBy($this->getUser());

        // Définit la date (aujourd'hui par défaut)
        $entryDate = isset($data['entryDate'])
            ? new \DateTimeImmutable($data['entryDate'])
            : new \DateTimeImmutable();
        $entry->setEntryDate($entryDate);

        if (isset($data['category'])) {
            $entry->setCategory($data['category']);
        }

        if (isset($data['notes'])) {
            $entry->setNotes($data['notes']);
        }

        $this->em->persist($entry);
        $this->em->flush();

        // Log l'écriture comptable
        $this->logger->log(
            ActionLoggerService::ACTION_CREATE,
            sprintf('Nouvelle écriture comptable: %s (%s)', $entry->getLabel(), $entry->getType()),
            'AccountingEntry',
            $entry->getId(),
            sprintf(
                'Montant: %s€, Mode: %s, Catégorie: %s',
                $entry->getAmount(),
                $entry->getPaymentMethodLabel(),
                $entry->getCategory() ?? 'Aucune'
            )
        );

        // Si paiement en espèces, retourne les infos pour validation caisse
        $needsCashValidation = $data['paymentMethod'] === 'especes' && $data['type'] === 'recette';

        return $this->json([
            'success' => true,
            'entry' => [
                'id' => $entry->getId(),
                'entryNumber' => $entry->getEntryNumber(),
                'label' => $entry->getLabel(),
                'amount' => $entry->getAmount(),
                'type' => $entry->getType(),
                'paymentMethod' => $entry->getPaymentMethod(),
            ],
            'needsCashValidation' => $needsCashValidation,
            'suggestedBills' => $needsCashValidation ? $this->suggestBillsForAmount($amount) : null,
        ]);
    }

    /**
     * Suggère les billets/pièces pour un montant
     */
    private function suggestBillsForAmount(float $amount): array
    {
        // Utilise les centimes pour éviter les problèmes de précision
        $denominations = [
            50000 => 'bills500',  // 500€ = 50000 centimes
            20000 => 'bills200',
            10000 => 'bills100',
            5000 => 'bills050',
            2000 => 'bills020',
            1000 => 'bills010',
            500 => 'bills005',
            200 => 'coins200',
            100 => 'coins100',
            50 => 'coins050',
            20 => 'coins020',
            10 => 'coins010',
            5 => 'coins005',
            2 => 'coins002',
            1 => 'coins001',
        ];

        $suggested = [];
        $remainingCents = (int)round($amount * 100); // Convertit en centimes

        foreach ($denominations as $cents => $field) {
            if ($remainingCents >= $cents) {
                $count = (int)floor($remainingCents / $cents);
                $suggested[$field] = $count;
                $remainingCents -= $count * $cents;
            }
        }

        return $suggested;
    }

    /**
     * Valide l'ajout d'espèces dans la caisse
     */
    #[Route('/validate-cash', name: 'app_admin_cash_register_validate_cash', methods: ['POST'])]
    public function validateCash(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        // Ajoute les pièces/billets spécifiés
        if (isset($data['coins001'])) $register->setCoins001($register->getCoins001() + (int)$data['coins001']);
        if (isset($data['coins002'])) $register->setCoins002($register->getCoins002() + (int)$data['coins002']);
        if (isset($data['coins005'])) $register->setCoins005($register->getCoins005() + (int)$data['coins005']);
        if (isset($data['coins010'])) $register->setCoins010($register->getCoins010() + (int)$data['coins010']);
        if (isset($data['coins020'])) $register->setCoins020($register->getCoins020() + (int)$data['coins020']);
        if (isset($data['coins050'])) $register->setCoins050($register->getCoins050() + (int)$data['coins050']);
        if (isset($data['coins100'])) $register->setCoins100($register->getCoins100() + (int)$data['coins100']);
        if (isset($data['coins200'])) $register->setCoins200($register->getCoins200() + (int)$data['coins200']);

        if (isset($data['bills005'])) $register->setBills005($register->getBills005() + (int)$data['bills005']);
        if (isset($data['bills010'])) $register->setBills010($register->getBills010() + (int)$data['bills010']);
        if (isset($data['bills020'])) $register->setBills020($register->getBills020() + (int)$data['bills020']);
        if (isset($data['bills050'])) $register->setBills050($register->getBills050() + (int)$data['bills050']);
        if (isset($data['bills100'])) $register->setBills100($register->getBills100() + (int)$data['bills100']);
        if (isset($data['bills200'])) $register->setBills200($register->getBills200() + (int)$data['bills200']);
        if (isset($data['bills500'])) $register->setBills500($register->getBills500() + (int)$data['bills500']);

        // Recalcule
        $register->calculateTotalCash();

        // Calcule le total cahier avec l'initialisation
        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;
        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
        $entriesStartDate = new \DateTimeImmutable($today->format('Y-m-01'));

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);
        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

        $register->setTotalBook(number_format($monthBalance, 2, '.', ''));
        $register->calculateDifference();

        $this->em->persist($register);
        $this->em->flush();

        // Log l'ajout d'espèces en caisse
        $this->logger->log(
            ActionLoggerService::ACTION_UPDATE,
            'Ajout d\'espèces en caisse (paiement reçu)',
            'CashRegister',
            $register->getId(),
            sprintf(
                'Nouveau total espèces: %s€, Écart: %s€',
                $register->getTotalCash(),
                $register->getDifference()
            )
        );

        return $this->json([
            'success' => true,
            'totalCash' => $register->getTotalCash(),
            'difference' => $register->getDifference(),
            'isBalanced' => $register->isBalanced(),
        ]);
    }

    /**
     * Page du cahier de comptabilité
     */
    #[Route('/cahier', name: 'app_admin_accounting_book')]
    public function accountingBook(Request $request): Response
    {
        // Log page access
        $this->logger->log(
            ActionLoggerService::ACTION_VIEW,
            'Consultation du cahier comptable'
        );

        $page = max(1, $request->query->getInt('page', 1));
        $limit = 50;

        // Filtre par période
        $startDate = $request->query->get('start')
            ? new \DateTimeImmutable($request->query->get('start'))
            : new \DateTimeImmutable('first day of this month');

        $endDate = $request->query->get('end')
            ? new \DateTimeImmutable($request->query->get('end'))
            : new \DateTimeImmutable('last day of this month');

        $entries = $this->accountingEntryRepo->findByDateRange($startDate, $endDate, true);

        $totalRecettes = $this->accountingEntryRepo->calculateRecettes($startDate, $endDate);
        $totalDepenses = $this->accountingEntryRepo->calculateDepenses($startDate, $endDate);
        $balance = $totalRecettes - $totalDepenses;

        return $this->render('admin/cash_register/accounting_book.html.twig', [
            'entries' => $entries,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_recettes' => $totalRecettes,
            'total_depenses' => $totalDepenses,
            'balance' => $balance,
        ]);
    }

    /**
     * Annule une écriture (soft delete)
     */
    #[Route('/cancel-entry/{id}', name: 'app_admin_accounting_cancel_entry', methods: ['POST'])]
    #[IsGranted(Permission::CASH_OPERATE)]
    public function cancelEntry(AccountingEntry $entry, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $reason = $data['reason'] ?? 'Aucune raison spécifiée';

        $entry->cancel($this->getUser(), $reason);
        $this->em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Écriture annulée avec succès',
        ]);
    }

    /**
     * Export mensuel PDF
     */
    #[Route('/export/monthly/{year}/{month}', name: 'app_admin_accounting_export_monthly')]
    public function exportMonthly(int $year, int $month): Response
    {
        $report = $this->accountingEntryRepo->getMonthlyReport($year, $month);

        return $this->render('admin/cash_register/export_monthly.html.twig', [
            'report' => $report,
            'year' => $year,
            'month' => $month,
        ]);
    }

    /**
     * Export annuel PDF
     */
    #[Route('/export/annual/{year}', name: 'app_admin_accounting_export_annual')]
    public function exportAnnual(int $year): Response
    {
        $report = $this->accountingEntryRepo->getAnnualReport($year);

        return $this->render('admin/cash_register/export_annual.html.twig', [
            'report' => $report,
            'year' => $year,
        ]);
    }

    /**
     * API: Obtient les totaux du jour en temps réel
     */
    #[Route('/api/today-totals', name: 'app_admin_cash_register_api_today_totals', methods: ['GET'])]
    public function getTodayTotals(): JsonResponse
    {
        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
        $entriesStartDate = new \DateTimeImmutable($today->format('Y-m-01'));

        // Récupère l'initialisation si elle existe
        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);

        // Le solde total = montant initial du cahier + recettes - dépenses (depuis init)
        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

        return $this->json([
            'totalCash' => $register->getTotalCash(),
            'totalBook' => number_format($monthBalance, 2, '.', ''),
            'difference' => number_format((float)$register->getTotalCash() - $monthBalance, 2, '.', ''),
            'recettes' => number_format($monthRecettes, 2, '.', ''),
            'depenses' => number_format($monthDepenses, 2, '.', ''),
            'balance' => number_format($monthBalance, 2, '.', ''),
        ]);
    }

    /**
     * ROUTE TEMPORAIRE: Force la mise à jour du total cahier
     */
    #[Route('/force-update-book', name: 'app_admin_cash_register_force_update')]
    public function forceUpdateBook(): JsonResponse
    {
        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
        $entriesStartDate = new \DateTimeImmutable($today->format('Y-m-01'));

        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);
        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

        $register->setTotalBook(number_format($monthBalance, 2, '.', ''));
        $register->calculateDifference();

        $this->em->persist($register);
        $this->em->flush();

        return $this->json([
            'success' => true,
            'totalBook' => $register->getTotalBook(),
            'difference' => $register->getDifference(),
            'recettes' => $monthRecettes,
            'depenses' => $monthDepenses,
        ]);
    }

    // ========================================
    // CLÔTURES MENSUELLES
    // ========================================

    /**
     * Page de gestion des clôtures mensuelles
     */
    #[Route('/closures', name: 'app_admin_accounting_closures')]
    public function closures(): Response
    {
        $closures = $this->closureRepo->findAllClosures();
        $currentMonth = $this->closureRepo->findOrCreateCurrentMonth();

        return $this->render('admin/cash_register/closures.html.twig', [
            'closures' => $closures,
            'current_month' => $currentMonth,
        ]);
    }

    /**
     * Prépare une clôture mensuelle (calcule les totaux)
     */
    #[Route('/closures/prepare/{year}/{month}', name: 'app_admin_accounting_prepare_closure')]
    public function prepareClosure(int $year, int $month): Response
    {
        // Vérifie que le mois est dans le passé ou le mois en cours
        $now = new \DateTimeImmutable();
        $targetDate = new \DateTimeImmutable("$year-$month-01");

        if ($targetDate > $now->modify('first day of this month')) {
            $this->addFlash('error', $this->translator->trans('flash.closure_future_month'));
            return $this->redirectToRoute('app_admin_accounting_closures');
        }

        // Trouve ou crée la clôture
        $closure = $this->closureRepo->findByYearMonth($year, $month);

        if (!$closure) {
            $closure = new MonthlyAccountingClosure();
            $closure->setYear($year);
            $closure->setMonth($month);

            $periodStart = new \DateTimeImmutable("$year-$month-01");
            $periodEnd = $periodStart->modify('last day of this month');

            $closure->setPeriodStart($periodStart);
            $closure->setPeriodEnd($periodEnd);
        }

        if ($closure->isClosed()) {
            $this->addFlash('warning', $this->translator->trans('flash.closure_already_closed'));
            return $this->redirectToRoute('app_admin_accounting_closures');
        }

        // Calcule les totaux
        $periodStart = $closure->getPeriodStart();
        $periodEnd = $closure->getPeriodEnd();

        $totalRecettes = $this->accountingEntryRepo->calculateRecettes($periodStart, $periodEnd);
        $totalDepenses = $this->accountingEntryRepo->calculateDepenses($periodStart, $periodEnd);
        $balance = $totalRecettes - $totalDepenses;

        $entries = $this->accountingEntryRepo->findByDateRange($periodStart, $periodEnd, true);
        $cancelledCount = $this->accountingEntryRepo->countCancelled($periodStart, $periodEnd);

        $closure->setTotalRecettes(number_format($totalRecettes, 2, '.', ''));
        $closure->setTotalDepenses(number_format($totalDepenses, 2, '.', ''));
        $closure->setBalance(number_format($balance, 2, '.', ''));
        $closure->setEntryCount(count($entries));
        $closure->setCancelledEntryCount($cancelledCount);

        $this->em->persist($closure);
        $this->em->flush();

        return $this->render('admin/cash_register/prepare_closure.html.twig', [
            'closure' => $closure,
            'entries' => $entries,
            'total_recettes' => $totalRecettes,
            'total_depenses' => $totalDepenses,
            'balance' => $balance,
        ]);
    }

    /**
     * Clôture définitive d'un mois
     */
    #[Route('/closures/close/{id}', name: 'app_admin_accounting_close_month', methods: ['POST'])]
    public function closeMonth(MonthlyAccountingClosure $closure, Request $request): JsonResponse
    {
        if ($closure->isClosed()) {
            return $this->json([
                'success' => false,
                'error' => 'Ce mois est déjà clôturé'
            ], 400);
        }

        $data = json_decode($request->getContent(), true);
        $notes = $data['notes'] ?? null;
        $cashCounting = $data['cashCounting'] ?? null;

        try {
            // Enregistre le comptage de caisse final si fourni
            if ($cashCounting && !empty(array_filter($cashCounting))) {
                // Utilise le dernier jour du mois pour le comptage final
                $lastDay = $closure->getPeriodEnd();
                $register = $this->cashRegisterRepo->findOrCreateToday($lastDay, $this->getUser());

                // Met à jour les pièces
                if (isset($cashCounting['coins001'])) $register->setCoins001((int)$cashCounting['coins001']);
                if (isset($cashCounting['coins002'])) $register->setCoins002((int)$cashCounting['coins002']);
                if (isset($cashCounting['coins005'])) $register->setCoins005((int)$cashCounting['coins005']);
                if (isset($cashCounting['coins010'])) $register->setCoins010((int)$cashCounting['coins010']);
                if (isset($cashCounting['coins020'])) $register->setCoins020((int)$cashCounting['coins020']);
                if (isset($cashCounting['coins050'])) $register->setCoins050((int)$cashCounting['coins050']);
                if (isset($cashCounting['coins100'])) $register->setCoins100((int)$cashCounting['coins100']);
                if (isset($cashCounting['coins200'])) $register->setCoins200((int)$cashCounting['coins200']);

                // Met à jour les billets
                if (isset($cashCounting['bills005'])) $register->setBills005((int)$cashCounting['bills005']);
                if (isset($cashCounting['bills010'])) $register->setBills010((int)$cashCounting['bills010']);
                if (isset($cashCounting['bills020'])) $register->setBills020((int)$cashCounting['bills020']);
                if (isset($cashCounting['bills050'])) $register->setBills050((int)$cashCounting['bills050']);
                if (isset($cashCounting['bills100'])) $register->setBills100((int)$cashCounting['bills100']);
                if (isset($cashCounting['bills200'])) $register->setBills200((int)$cashCounting['bills200']);
                if (isset($cashCounting['bills500'])) $register->setBills500((int)$cashCounting['bills500']);

                // Calcule les totaux
                $register->calculateTotalCash();
                $register->setTotalBook(number_format($closure->getBalance(), 2, '.', ''));
                $register->calculateDifference();

                // Ajoute une note si la caisse a été comptée lors de la clôture
                $register->setNotes('Comptage final de clôture du mois ' . $closure->getPeriodName());

                $this->em->persist($register);
            }

            $closure->close($this->getUser(), $notes);
            $this->em->flush();

            return $this->json([
                'success' => true,
                'message' => 'Mois clôturé avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Rouvre un mois clôturé (administrateurs seulement)
     */
    #[Route('/closures/reopen/{id}', name: 'app_admin_accounting_reopen_month', methods: ['POST'])]
    #[IsGranted(Permission::CASH_ADMIN)]
    public function reopenMonth(MonthlyAccountingClosure $closure): JsonResponse
    {
        if (!$closure->isClosed()) {
            return $this->json([
                'success' => false,
                'error' => 'Ce mois n\'est pas clôturé'
            ], 400);
        }

        try {
            $closure->reopen();
            $this->em->flush();

            return $this->json([
                'success' => true,
                'message' => 'Mois réouvert avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Initialise la caisse avec un solde de départ
     */
    #[Route('/initialize', name: 'app_admin_cash_register_initialize', methods: ['POST'])]
    #[IsGranted(Permission::CASH_OPERATE)]
    public function initializeCash(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $notes = $data['notes'] ?? null;
        $bookAmount = $data['bookAmount'] ?? null;
        $initDate = $data['initDate'] ?? null;

        if ($bookAmount === null || $bookAmount < 0) {
            return $this->json([
                'success' => false,
                'error' => 'Montant du cahier invalide'
            ], 400);
        }

        $date = $initDate ? new \DateTimeImmutable($initDate) : new \DateTimeImmutable();

        // Vérifie si une initialisation existe déjà pour cette date
        if ($this->cashInitRepo->existsForDate($date)) {
            return $this->json([
                'success' => false,
                'error' => 'Une initialisation existe déjà pour cette date'
            ], 400);
        }

        try {
            $initialization = new CashInitialization();
            $initialization->setInitDate($date);
            $initialization->setBookAmount((string)$bookAmount);
            $initialization->setNotes($notes);
            $initialization->setCreatedBy($this->getUser());

            // Met à jour les pièces
            if (isset($data['coins001'])) $initialization->setCoins001((int)$data['coins001']);
            if (isset($data['coins002'])) $initialization->setCoins002((int)$data['coins002']);
            if (isset($data['coins005'])) $initialization->setCoins005((int)$data['coins005']);
            if (isset($data['coins010'])) $initialization->setCoins010((int)$data['coins010']);
            if (isset($data['coins020'])) $initialization->setCoins020((int)$data['coins020']);
            if (isset($data['coins050'])) $initialization->setCoins050((int)$data['coins050']);
            if (isset($data['coins100'])) $initialization->setCoins100((int)$data['coins100']);
            if (isset($data['coins200'])) $initialization->setCoins200((int)$data['coins200']);

            // Met à jour les billets
            if (isset($data['bills005'])) $initialization->setBills005((int)$data['bills005']);
            if (isset($data['bills010'])) $initialization->setBills010((int)$data['bills010']);
            if (isset($data['bills020'])) $initialization->setBills020((int)$data['bills020']);
            if (isset($data['bills050'])) $initialization->setBills050((int)$data['bills050']);
            if (isset($data['bills100'])) $initialization->setBills100((int)$data['bills100']);
            if (isset($data['bills200'])) $initialization->setBills200((int)$data['bills200']);
            if (isset($data['bills500'])) $initialization->setBills500((int)$data['bills500']);

            // Calcule le total des espèces
            $initialization->calculateTotalCash();

            $this->em->persist($initialization);

            // Initialise aussi la caisse du jour avec ces valeurs
            $register = $this->cashRegisterRepo->findOrCreateToday($date, $this->getUser());

            // Copie les valeurs de comptage
            $register->setCoins001($initialization->getCoins001());
            $register->setCoins002($initialization->getCoins002());
            $register->setCoins005($initialization->getCoins005());
            $register->setCoins010($initialization->getCoins010());
            $register->setCoins020($initialization->getCoins020());
            $register->setCoins050($initialization->getCoins050());
            $register->setCoins100($initialization->getCoins100());
            $register->setCoins200($initialization->getCoins200());

            $register->setBills005($initialization->getBills005());
            $register->setBills010($initialization->getBills010());
            $register->setBills020($initialization->getBills020());
            $register->setBills050($initialization->getBills050());
            $register->setBills100($initialization->getBills100());
            $register->setBills200($initialization->getBills200());
            $register->setBills500($initialization->getBills500());

            // Calcule les totaux
            $register->calculateTotalCash();
            $register->setTotalBook($initialization->getBookAmount());
            $register->calculateDifference();

            $this->em->persist($register);
            $this->em->flush();

            // Log l'initialisation
            $this->logger->log(
                ActionLoggerService::ACTION_CREATE,
                'Initialisation de la caisse',
                'CashInitialization',
                $initialization->getId(),
                sprintf(
                    'Date: %s, Espèces: %s€, Cahier: %s€',
                    $initialization->getInitDate()->format('d/m/Y'),
                    $initialization->getTotalCash(),
                    $initialization->getBookAmount()
                )
            );

            return $this->json([
                'success' => true,
                'message' => 'Caisse initialisée avec succès',
                'totalCash' => $initialization->getTotalCash(),
                'bookAmount' => $initialization->getBookAmount()
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Clôture mensuelle - Crée une nouvelle initialisation pour démarrer un nouveau mois
     */
    #[Route('/monthly-closure', name: 'app_admin_cash_register_monthly_closure', methods: ['POST'])]
    #[IsGranted(Permission::CASH_OPERATE)]
    public function monthlyClosure(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $bookAmount = $data['bookAmount'] ?? null;
        $closureDate = $data['closureDate'] ?? null;
        $notes = $data['notes'] ?? null;

        if ($bookAmount === null || $bookAmount < 0) {
            return $this->json([
                'success' => false,
                'error' => 'Montant du cahier invalide'
            ], 400);
        }

        $date = $closureDate ? new \DateTimeImmutable($closureDate) : new \DateTimeImmutable();

        try {
            // Supprime l'ancienne initialisation si elle existe
            $oldInit = $this->cashInitRepo->findLatest();
            if ($oldInit) {
                // Log la suppression de l'ancienne initialisation
                $this->logger->log(
                    ActionLoggerService::ACTION_DELETE,
                    sprintf('Suppression de l\'ancienne initialisation (clôture mensuelle)'),
                    'CashInitialization',
                    $oldInit->getId(),
                    sprintf('Ancien montant: %s€', $oldInit->getBookAmount())
                );
                $this->em->remove($oldInit);
            }

            // Crée la nouvelle initialisation
            $initialization = new CashInitialization();
            $initialization->setInitDate($date);
            $initialization->setBookAmount(number_format((float)$bookAmount, 2, '.', ''));
            $initialization->setNotes($notes ? 'Clôture mensuelle: ' . $notes : 'Clôture mensuelle');
            $initialization->setCreatedBy($this->getUser());

            // Récupère le comptage actuel de la caisse
            $today = new \DateTimeImmutable();
            $currentRegister = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

            // Copie le comptage actuel vers l'initialisation
            $initialization->setCoins001($currentRegister->getCoins001());
            $initialization->setCoins002($currentRegister->getCoins002());
            $initialization->setCoins005($currentRegister->getCoins005());
            $initialization->setCoins010($currentRegister->getCoins010());
            $initialization->setCoins020($currentRegister->getCoins020());
            $initialization->setCoins050($currentRegister->getCoins050());
            $initialization->setCoins100($currentRegister->getCoins100());
            $initialization->setCoins200($currentRegister->getCoins200());
            $initialization->setBills005($currentRegister->getBills005());
            $initialization->setBills010($currentRegister->getBills010());
            $initialization->setBills020($currentRegister->getBills020());
            $initialization->setBills050($currentRegister->getBills050());
            $initialization->setBills100($currentRegister->getBills100());
            $initialization->setBills200($currentRegister->getBills200());
            $initialization->setBills500($currentRegister->getBills500());
            $initialization->calculateTotalCash();

            $this->em->persist($initialization);
            $this->em->flush();

            // Log la nouvelle initialisation
            $this->logger->log(
                ActionLoggerService::ACTION_CREATE,
                'Clôture mensuelle - Nouvelle initialisation créée',
                'CashInitialization',
                $initialization->getId(),
                sprintf(
                    'Date: %s, Montant cahier: %s€, Espèces: %s€',
                    $date->format('d/m/Y'),
                    $initialization->getBookAmount(),
                    $initialization->getTotalCash()
                )
            );

            return $this->json([
                'success' => true,
                'message' => 'Clôture mensuelle effectuée avec succès',
                'newInitId' => $initialization->getId(),
                'bookAmount' => $initialization->getBookAmount(),
                'totalCash' => $initialization->getTotalCash()
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Récupère l'initialisation actuelle
     */
    #[Route('/api/current-initialization', name: 'app_admin_cash_register_current_init', methods: ['GET'])]
    public function getCurrentInitialization(): JsonResponse
    {
        $init = $this->cashInitRepo->findLatest();

        if (!$init) {
            return $this->json([
                'exists' => false,
                'totalCash' => 0,
                'bookAmount' => 0
            ]);
        }

        return $this->json([
            'exists' => true,
            'id' => $init->getId(),
            'totalCash' => (float)$init->getTotalCash(),
            'bookAmount' => (float)$init->getBookAmount(),
            'date' => $init->getInitDate()->format('d/m/Y'),
            'notes' => $init->getNotes(),
            'createdBy' => $init->getCreatedBy()->getPrenom() . ' ' . $init->getCreatedBy()->getNom(),
            'counting' => [
                'coins001' => $init->getCoins001(),
                'coins002' => $init->getCoins002(),
                'coins005' => $init->getCoins005(),
                'coins010' => $init->getCoins010(),
                'coins020' => $init->getCoins020(),
                'coins050' => $init->getCoins050(),
                'coins100' => $init->getCoins100(),
                'coins200' => $init->getCoins200(),
                'bills005' => $init->getBills005(),
                'bills010' => $init->getBills010(),
                'bills020' => $init->getBills020(),
                'bills050' => $init->getBills050(),
                'bills100' => $init->getBills100(),
                'bills200' => $init->getBills200(),
                'bills500' => $init->getBills500(),
            ]
        ]);
    }

    /**
     * Supprime l'initialisation de la caisse (admin seulement)
     */
    #[Route('/initialize/{id}/delete', name: 'app_admin_cash_register_delete_init', methods: ['DELETE'])]
    #[IsGranted(Permission::CASH_ADMIN)]
    public function deleteInitialization(CashInitialization $init): JsonResponse
    {
        try {
            $initDate = $init->getInitDate()->format('d/m/Y');
            $initId = $init->getId();

            // Log avant suppression
            $this->logger->log(
                ActionLoggerService::ACTION_DELETE,
                sprintf('Suppression de l\'initialisation de caisse du %s', $initDate),
                'CashInitialization',
                $initId,
                sprintf('Espèces: %s€, Cahier: %s€', $init->getTotalCash(), $init->getBookAmount())
            );

            $this->em->remove($init);
            $this->em->flush();

            return $this->json([
                'success' => true,
                'message' => 'Initialisation supprimée avec succès'
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    // ========================================
    // CLÔTURES DE CAISSE (SNAPSHOTS)
    // ========================================

    /**
     * Crée une clôture de caisse (snapshot sans réinitialisation)
     */
    #[Route('/close', name: 'app_admin_cash_register_close', methods: ['POST'])]
    public function closeCashRegister(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $notes = $data['notes'] ?? null;

        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        $monthStart = new \DateTimeImmutable($today->format('Y-m-01'));
        $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
        $entriesStartDate = $monthStart;

        // Récupère l'initialisation
        $initialization = $this->cashInitRepo->findLatest();
        $initialBookAmount = 0;

        if ($initialization && $initialization->getInitDate() <= $today) {
            $initialBookAmount = (float)$initialization->getBookAmount();
            $entriesStartDate = $initialization->getInitDate();
        }

        // Calcule les totaux DEPUIS l'initialisation
        $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
        $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd);
        $entriesCount = count($this->accountingEntryRepo->findByDateRange($entriesStartDate, $monthEnd));

        $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;
        $totalCash = (float)$register->getTotalCash();
        $difference = $totalCash - $monthBalance;

        try {
            // Crée la clôture (snapshot)
            $closure = new CashClosure();
            $closure->setClosureDate($today);
            $closure->setClosedBy($this->getUser());
            $closure->setTotalCash(number_format($totalCash, 2, '.', ''));
            $closure->setTotalBook(number_format($monthBalance, 2, '.', ''));
            $closure->setDifference(number_format($difference, 2, '.', ''));
            $closure->setTotalRecettes(number_format($monthRecettes, 2, '.', ''));
            $closure->setTotalDepenses(number_format($monthDepenses, 2, '.', ''));
            $closure->setEntriesCount($entriesCount);

            // Copie le comptage des pièces et billets
            $closure->setCoins001($register->getCoins001());
            $closure->setCoins002($register->getCoins002());
            $closure->setCoins005($register->getCoins005());
            $closure->setCoins010($register->getCoins010());
            $closure->setCoins020($register->getCoins020());
            $closure->setCoins050($register->getCoins050());
            $closure->setCoins100($register->getCoins100());
            $closure->setCoins200($register->getCoins200());

            $closure->setBills005($register->getBills005());
            $closure->setBills010($register->getBills010());
            $closure->setBills020($register->getBills020());
            $closure->setBills050($register->getBills050());
            $closure->setBills100($register->getBills100());
            $closure->setBills200($register->getBills200());
            $closure->setBills500($register->getBills500());

            if ($notes) {
                $closure->setNotes($notes);
            }

            $this->em->persist($closure);
            $this->em->flush();

            // Génère le PDF
            $pdfPath = $this->generateClosurePdf($closure);
            $closure->setPdfPath($pdfPath);
            $this->em->flush();

            // Log the closure creation with detailed information
            $details = sprintf(
                'Total espèces: %s €, Total cahier: %s €, Écart: %s €, Recettes: %s €, Dépenses: %s €',
                $closure->getTotalCash(),
                $closure->getTotalBook(),
                $closure->getDifference(),
                $closure->getTotalRecettes(),
                $closure->getTotalDepenses()
            );

            $this->logger->log(
                ActionLoggerService::ACTION_CREATE,
                'Création d\'une clôture de caisse',
                'CashClosure',
                $closure->getId(),
                $details
            );

            return $this->json([
                'success' => true,
                'message' => 'Clôture enregistrée avec succès',
                'closureId' => $closure->getId()
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Historique des clôtures
     */
    #[Route('/closures-history', name: 'app_admin_cash_closures_history')]
    public function closuresHistory(): Response
    {
        // Log page access
        $this->logger->log(
            ActionLoggerService::ACTION_VIEW,
            'Consultation de l\'historique des clôtures de caisse'
        );

        $closures = $this->cashClosureRepo->findAllClosures();

        return $this->render('admin/cash_register/closures_history.html.twig', [
            'closures' => $closures,
        ]);
    }

    /**
     * Télécharge le PDF d'une clôture
     */
    #[Route('/closure/{id}/pdf', name: 'app_admin_cash_closure_pdf')]
    public function downloadClosurePdf(CashClosure $closure): Response
    {
        $pdfPath = $this->getParameter('kernel.project_dir') . '/public' . $closure->getPdfPath();

        if (!file_exists($pdfPath)) {
            throw $this->createNotFoundException('PDF non trouvé');
        }

        // Log PDF download
        $this->logger->log(
            ActionLoggerService::ACTION_DOWNLOAD,
            'Téléchargement du PDF de clôture de caisse #' . $closure->getId(),
            'CashClosure',
            $closure->getId(),
            'Date de clôture: ' . $closure->getClosureDate()->format('d/m/Y à H:i')
        );

        return $this->file($pdfPath, 'cloture_caisse_' . $closure->getClosureDate()->format('Y-m-d_His') . '.pdf');
    }

    /**
     * Échange carte: enregistre le paiement CB dans le cahier et retire les espèces
     * Le client paie par carte, on lui donne l'équivalent en espèces
     */
    #[Route('/card-exchange', name: 'app_admin_cash_register_card_exchange', methods: ['POST'])]
    public function cardExchange(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validation du montant
        $amount = isset($data['amount']) ? (float)$data['amount'] : 0;
        if ($amount <= 0) {
            return $this->json([
                'success' => false,
                'error' => 'Montant invalide'
            ], 400);
        }

        $today = new \DateTimeImmutable();
        $register = $this->cashRegisterRepo->findOrCreateToday($today, $this->getUser());

        // Vérifie qu'on a assez de chaque dénomination pour le retrait
        $withdrawals = [];
        $totalWithdraw = 0;

        $denominations = [
            'coins001' => ['getter' => 'getCoins001', 'setter' => 'setCoins001', 'value' => 0.01],
            'coins002' => ['getter' => 'getCoins002', 'setter' => 'setCoins002', 'value' => 0.02],
            'coins005' => ['getter' => 'getCoins005', 'setter' => 'setCoins005', 'value' => 0.05],
            'coins010' => ['getter' => 'getCoins010', 'setter' => 'setCoins010', 'value' => 0.10],
            'coins020' => ['getter' => 'getCoins020', 'setter' => 'setCoins020', 'value' => 0.20],
            'coins050' => ['getter' => 'getCoins050', 'setter' => 'setCoins050', 'value' => 0.50],
            'coins100' => ['getter' => 'getCoins100', 'setter' => 'setCoins100', 'value' => 1.00],
            'coins200' => ['getter' => 'getCoins200', 'setter' => 'setCoins200', 'value' => 2.00],
            'bills005' => ['getter' => 'getBills005', 'setter' => 'setBills005', 'value' => 5.00],
            'bills010' => ['getter' => 'getBills010', 'setter' => 'setBills010', 'value' => 10.00],
            'bills020' => ['getter' => 'getBills020', 'setter' => 'setBills020', 'value' => 20.00],
            'bills050' => ['getter' => 'getBills050', 'setter' => 'setBills050', 'value' => 50.00],
            'bills100' => ['getter' => 'getBills100', 'setter' => 'setBills100', 'value' => 100.00],
            'bills200' => ['getter' => 'getBills200', 'setter' => 'setBills200', 'value' => 200.00],
            'bills500' => ['getter' => 'getBills500', 'setter' => 'setBills500', 'value' => 500.00],
        ];

        foreach ($denominations as $field => $config) {
            if (isset($data[$field]) && (int)$data[$field] > 0) {
                $requested = (int)$data[$field];
                $available = $register->{$config['getter']}();

                if ($requested > $available) {
                    return $this->json([
                        'success' => false,
                        'error' => sprintf(
                            'Pas assez de %s€ en caisse. Disponible: %d, Demandé: %d',
                            $config['value'],
                            $available,
                            $requested
                        )
                    ], 400);
                }

                $withdrawals[$field] = [
                    'count' => $requested,
                    'setter' => $config['setter'],
                    'newValue' => $available - $requested
                ];
                $totalWithdraw += $requested * $config['value'];
            }
        }

        if (empty($withdrawals)) {
            return $this->json([
                'success' => false,
                'error' => 'Aucune espèce sélectionnée pour le retrait'
            ], 400);
        }

        // Vérifie que le retrait ne rend pas la caisse négative
        $newTotal = (float)$register->getTotalCash() - $totalWithdraw;
        if ($newTotal < 0) {
            return $this->json([
                'success' => false,
                'error' => 'Ce retrait rendrait la caisse négative'
            ], 400);
        }

        try {
            // ÉTAPE 1: Crée UNE SEULE écriture - sortie d'espèces (dépense)
            // Le paiement CB va à la banque, pas dans la caisse - donc pas de recette ici
            // Seule la sortie d'espèces affecte le cahier (ce qui devrait être dans la caisse)
            $entry = new AccountingEntry();
            $entry->setEntryNumber($this->accountingEntryRepo->generateNextEntryNumber());
            $entry->setLabel(sprintf('Échange CB/ESP - %.2f€', $amount));
            $entry->setAmount(number_format($totalWithdraw, 2, '.', ''));
            $entry->setType('depense');
            $entry->setPaymentMethod('especes');
            $entry->setCategory('Échange CB');
            $entry->setNotes(sprintf('Client paie %.2f€ par CB, reçoit %.2f€ en espèces. Le CB va sur le compte bancaire.', $amount, $totalWithdraw));
            $entry->setCreatedBy($this->getUser());
            $entry->setEntryDate($today);

            $this->em->persist($entry);

            // ÉTAPE 2: Retire les espèces de la caisse physique
            foreach ($withdrawals as $field => $withdrawal) {
                $register->{$withdrawal['setter']}($withdrawal['newValue']);
            }

            // Recalcule le total caisse
            $register->calculateTotalCash();

            // Recalcule le total cahier avec l'initialisation
            $initialization = $this->cashInitRepo->findLatest();
            $initialBookAmount = 0;
            $monthEnd = new \DateTimeImmutable($today->format('Y-m-t'));
            $entriesStartDate = new \DateTimeImmutable($today->format('Y-m-01'));

            if ($initialization && $initialization->getInitDate() <= $today) {
                $initialBookAmount = (float)$initialization->getBookAmount();
                $entriesStartDate = $initialization->getInitDate();
            }

            // Le cahier diminue de la dépense espèces (pas de recette CB car ça va à la banque)
            $monthRecettes = $this->accountingEntryRepo->calculateRecettes($entriesStartDate, $monthEnd);
            $monthDepenses = $this->accountingEntryRepo->calculateDepenses($entriesStartDate, $monthEnd) + $totalWithdraw;
            $monthBalance = $initialBookAmount + $monthRecettes - $monthDepenses;

            $register->setTotalBook(number_format($monthBalance, 2, '.', ''));
            $register->calculateDifference();

            $this->em->persist($register);
            $this->em->flush();

            // Log l'échange
            $this->logger->log(
                ActionLoggerService::ACTION_CREATE,
                sprintf('Échange CB/ESP: %.2f€ CB reçu (banque), %.2f€ espèces données', $amount, $totalWithdraw),
                'AccountingEntry',
                $entry->getId(),
                'Échange carte - seule la sortie espèces affecte le cahier'
            );

            return $this->json([
                'success' => true,
                'message' => sprintf('Échange enregistré: %.2f€ CB (banque), %.2f€ espèces données', $amount, $totalWithdraw),
                'entry' => [
                    'id' => $entry->getId(),
                    'entryNumber' => $entry->getEntryNumber(),
                    'type' => 'depense',
                ],
                'totalCash' => $register->getTotalCash(),
                'totalBook' => $register->getTotalBook(),
                'difference' => $register->getDifference(),
                'isBalanced' => $register->isBalanced(),
                'counting' => [
                    'coins001' => $register->getCoins001(),
                    'coins002' => $register->getCoins002(),
                    'coins005' => $register->getCoins005(),
                    'coins010' => $register->getCoins010(),
                    'coins020' => $register->getCoins020(),
                    'coins050' => $register->getCoins050(),
                    'coins100' => $register->getCoins100(),
                    'coins200' => $register->getCoins200(),
                    'bills005' => $register->getBills005(),
                    'bills010' => $register->getBills010(),
                    'bills020' => $register->getBills020(),
                    'bills050' => $register->getBills050(),
                    'bills100' => $register->getBills100(),
                    'bills200' => $register->getBills200(),
                    'bills500' => $register->getBills500(),
                ]
            ]);

        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Génère le PDF de clôture
     */
    private function generateClosurePdf(CashClosure $closure): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);

        // Génère le HTML du PDF
        $html = $this->renderView('admin/cash_register/closure_pdf.html.twig', [
            'closure' => $closure,
        ]);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Sauvegarde le PDF
        $pdfDir = $this->getParameter('kernel.project_dir') . '/public/uploads/closures';
        if (!is_dir($pdfDir)) {
            mkdir($pdfDir, 0777, true);
        }

        $filename = 'closure_' . $closure->getId() . '_' . $closure->getClosureDate()->format('Y-m-d_His') . '.pdf';
        $filepath = $pdfDir . '/' . $filename;

        file_put_contents($filepath, $dompdf->output());

        return '/uploads/closures/' . $filename;
    }
}
