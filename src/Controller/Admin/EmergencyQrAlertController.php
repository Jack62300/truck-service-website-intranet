<?php

namespace App\Controller\Admin;

use App\Entity\EmergencyQrAlert;
use App\Repository\EmergencyQrAlertRepository;
use App\Security\Permission;
use App\Service\EmergencyQrAlertManager;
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
#[IsGranted(Permission::EMERGENCY_QR_ALERTS_VIEW)]
class EmergencyQrAlertController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {}

    #[Route('', name: 'admin_emergency_alerts')]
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
        $alerts = $repo->findActive();

        return new JsonResponse([
            'success' => true,
            'alerts' => array_map(fn($a) => [
                'id' => $a->getId(),
                'type' => 'emergency_qr',
                'zoneName' => $a->getQrCode()->getName(),
                'message' => sprintf('ALERTE URGENCE - Zone: %s', $a->getQrCode()->getName()),
                'createdAt' => $a->getCreatedAt()->format('Y-m-d H:i:s'),
                'hasLocation' => $a->hasLocation(),
                'location' => $a->hasLocation() ? [
                    'latitude' => $a->getLatitude(),
                    'longitude' => $a->getLongitude(),
                    'accuracy' => $a->getAccuracy(),
                ] : null,
            ], $alerts),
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
