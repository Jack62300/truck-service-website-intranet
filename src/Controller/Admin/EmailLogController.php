<?php

namespace App\Controller\Admin;

use App\Repository\EmailLogRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/email-logs')]
#[IsGranted('ROLE_ADMIN')]
class EmailLogController extends AbstractController
{
    #[Route('', name: 'admin_email_log_index', methods: ['GET'])]
    public function index(Request $request, EmailLogRepository $repository): Response
    {
        $type = $request->query->get('type');
        $status = $request->query->get('status');

        $qb = $repository->createQueryBuilder('l')
            ->orderBy('l.sentAt', 'DESC')
            ->setMaxResults(100);

        if ($type) {
            $qb->andWhere('l.type = :type')->setParameter('type', $type);
        }

        if ($status) {
            $qb->andWhere('l.status = :status')->setParameter('status', $status);
        }

        $logs = $qb->getQuery()->getResult();

        // Get unique types for filter
        $types = $repository->createQueryBuilder('l')
            ->select('DISTINCT l.type')
            ->orderBy('l.type', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return $this->render('admin/email_log/index.html.twig', [
            'logs' => $logs,
            'types' => $types,
            'currentType' => $type,
            'currentStatus' => $status,
        ]);
    }

    #[Route('/{id}', name: 'admin_email_log_show', methods: ['GET'])]
    public function show(int $id, EmailLogRepository $repository): Response
    {
        $log = $repository->find($id);

        if (!$log) {
            throw $this->createNotFoundException('Log non trouvé');
        }

        return $this->render('admin/email_log/show.html.twig', [
            'log' => $log,
        ]);
    }
}
