<?php

namespace App\Controller\Admin;

use App\Entity\EmergencyQrAlert;
use App\Entity\EmergencyQrAlertRead;
use App\Repository\EmergencyQrAlertRepository;
use App\Security\Permission;
use App\Service\EmergencyQrAlertManager;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/emergency-alerts')]
class EmergencyQrAlertController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $em,
    ) {}

    #[Route('', name: 'admin_emergency_alerts')]
    #[IsGranted(Permission::EMERGENCY_QR_ALERTS_VIEW)]
    public function index(Request $request, EmergencyQrAlertRepository $repo): Response
    {
        $dateFrom = $request->query->get('from');
        $dateTo = $request->query->get('to');
        $status = $request->query->get('status');

        $alerts = $repo->findFiltered($dateFrom, $dateTo, $status);

        return $this->render('admin/emergency_qr/alerts/index.html.twig', [
            'alerts' => $alerts,
            'filters' => [
                'from' => $dateFrom,
                'to' => $dateTo,
                'status' => $status,
            ],
            'stats' => [
                'total' => count($alerts),
                'active' => $repo->countActive(),
                'today' => $repo->countToday(),
            ],
        ]);
    }

    #[Route('/api/unread', name: 'admin_emergency_alerts_api_unread', methods: ['GET'])]
    public function apiUnread(EmergencyQrAlertRepository $repo): JsonResponse
    {
        $user = $this->getUser();
        $alerts = $repo->findActive();

        $unread = [];
        foreach ($alerts as $a) {
            if ($a->isReadBy($user)) {
                continue;
            }
            $data = [
                'id' => $a->getId(),
                'type' => 'emergency_qr',
                'zoneName' => $a->getQrCode()->getName(),
                'message' => sprintf('ALERTE URGENCE - Zone: %s', $a->getQrCode()->getName()),
                'reason' => $a->getReason(),
                'createdAt' => $a->getCreatedAt()->format('Y-m-d H:i:s'),
                'hasLocation' => $a->hasLocation(),
                'location' => $a->hasLocation() ? [
                    'latitude' => $a->getLatitude(),
                    'longitude' => $a->getLongitude(),
                    'accuracy' => $a->getAccuracy(),
                ] : null,
            ];
            $unread[] = $data;
        }

        return new JsonResponse([
            'success' => true,
            'alerts' => $unread,
        ]);
    }

    #[Route('/api/{id}/mark-read', name: 'admin_emergency_alert_mark_read', methods: ['POST'])]
    public function apiMarkRead(int $id, EmergencyQrAlertRepository $repo): JsonResponse
    {
        $user = $this->getUser();
        $alert = $repo->find($id);

        if (!$alert) {
            return new JsonResponse(['success' => false, 'error' => 'Alerte non trouvée'], 404);
        }

        if ($alert->isReadBy($user)) {
            return new JsonResponse(['success' => true, 'message' => 'Déjà lue']);
        }

        $read = new EmergencyQrAlertRead();
        $read->setEmergencyQrAlert($alert);
        $read->setUser($user);

        $this->em->persist($read);
        $this->em->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/history', name: 'admin_emergency_alerts_history')]
    public function history(Request $request, EmergencyQrAlertRepository $repo): Response
    {
        $dateFrom = $request->query->get('from');
        $dateTo = $request->query->get('to');
        $status = $request->query->get('status');

        $alerts = $repo->findFiltered($dateFrom, $dateTo, $status);

        return $this->render('admin/emergency_qr/alerts/history.html.twig', [
            'alerts' => $alerts,
            'filters' => [
                'from' => $dateFrom,
                'to' => $dateTo,
                'status' => $status,
            ],
        ]);
    }

    #[Route('/{id}/resolve', name: 'admin_emergency_alert_resolve', methods: ['POST'])]
    #[IsGranted(Permission::EMERGENCY_QR_ALERTS_ACKNOWLEDGE)]
    public function resolve(
        EmergencyQrAlert $alert,
        Request $request,
        EmergencyQrAlertManager $manager
    ): Response {
        if (!$this->isCsrfTokenValid('resolve_' . $alert->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $manager->resolve($alert, $this->getUser());

        $this->addFlash('success', $this->translator->trans('emergency_qr.flash.alert_resolved'));
        return $this->redirectToRoute('admin_emergency_alerts');
    }

    #[Route('/export-pdf', name: 'admin_emergency_alerts_export_pdf')]
    #[IsGranted(Permission::EMERGENCY_QR_ALERTS_VIEW)]
    public function exportPdf(Request $request, EmergencyQrAlertRepository $repo): Response
    {
        $dateFrom = $request->query->get('from');
        $dateTo = $request->query->get('to');
        $status = $request->query->get('status');

        $alerts = $repo->findFiltered($dateFrom, $dateTo, $status);

        $html = $this->renderView('admin/emergency_qr/alerts/pdf_export.html.twig', [
            'alerts' => $alerts,
            'filters' => [
                'from' => $dateFrom,
                'to' => $dateTo,
                'status' => $status,
            ],
            'exportDate' => new \DateTimeImmutable(),
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = sprintf('alertes_urgence_%s.pdf', date('Y-m-d_H-i'));

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
