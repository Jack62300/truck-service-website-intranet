<?php

namespace App\Controller\Admin;

use App\Entity\Ticket;
use App\Entity\TicketMessage;
use App\Entity\User;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/tickets')]
#[IsGranted('ROLE_DEV')]
class TicketAdminController extends AbstractController
{
    #[Route('', name: 'admin_ticket_index', methods: ['GET'])]
    public function index(TicketRepository $ticketRepo): Response
    {
        return $this->render('admin/ticket/index.html.twig', [
            'tickets' => $ticketRepo->findAllOrderedByDate(),
            'statuses' => Ticket::STATUS_LABELS,
        ]);
    }

    #[Route('/{id}', name: 'admin_ticket_show', methods: ['GET', 'POST'])]
    public function show(Ticket $ticket, Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'change_status') {
                $newStatus = $request->request->get('status', '');
                if (array_key_exists($newStatus, Ticket::STATUS_LABELS)) {
                    $ticket->setStatus($newStatus);
                    $em->flush();
                    $this->addFlash('success', 'Statut mis à jour.');
                }
            } elseif ($action === 'reply') {
                $content = trim($request->request->get('message', ''));
                if ($content !== '') {
                    $message = new TicketMessage();
                    $message->setContent($content)
                        ->setAuthor($user)
                        ->setTicket($ticket);
                    $em->persist($message);
                    $em->flush();
                    $this->addFlash('success', 'Réponse envoyée.');
                }
            } elseif ($action === 'request_info') {
                $content = trim($request->request->get('message', ''));
                if ($content !== '') {
                    $message = new TicketMessage();
                    $message->setContent($content)
                        ->setAuthor($user)
                        ->setTicket($ticket);
                    $ticket->setStatus(Ticket::STATUS_INFO_COMPLEMENTAIRE);
                    $em->persist($message);
                    $em->flush();
                    $this->addFlash('success', 'Demande d\'information envoyée.');
                }
            }

            return $this->redirectToRoute('admin_ticket_show', ['id' => $ticket->getId()]);
        }

        return $this->render('admin/ticket/show.html.twig', [
            'ticket' => $ticket,
            'statuses' => Ticket::STATUS_LABELS,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_ticket_delete', methods: ['POST'])]
    public function delete(Ticket $ticket, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_ticket_' . $ticket->getId(), $token)) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_ticket_index');
        }

        $em->remove($ticket);
        $em->flush();

        $this->addFlash('success', 'Ticket supprimé.');
        return $this->redirectToRoute('admin_ticket_index');
    }
}
