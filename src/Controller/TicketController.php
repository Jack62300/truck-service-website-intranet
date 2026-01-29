<?php

namespace App\Controller;

use App\Entity\Ticket;
use App\Entity\TicketMessage;
use App\Entity\User;
use App\Repository\TicketCategoryRepository;
use App\Repository\TicketRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/tickets')]
#[IsGranted('ROLE_USER')]
class TicketController extends AbstractController
{
    #[Route('', name: 'ticket_index', methods: ['GET'])]
    public function index(TicketRepository $ticketRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('ticket/index.html.twig', [
            'tickets' => $ticketRepo->findByUser($user),
        ]);
    }

    #[Route('/new', name: 'ticket_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, TicketCategoryRepository $categoryRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            $categoryId = $request->request->getInt('category');
            $subject = trim($request->request->get('subject', ''));
            $description = trim($request->request->get('description', ''));

            if ($subject === '' || $description === '' || $categoryId === 0) {
                $this->addFlash('danger', 'Tous les champs sont obligatoires.');
                return $this->redirectToRoute('ticket_new');
            }

            $category = $categoryRepo->find($categoryId);
            if (!$category || !$category->isActive()) {
                $this->addFlash('danger', 'Catégorie invalide.');
                return $this->redirectToRoute('ticket_new');
            }

            $ticket = new Ticket();
            $ticket->setSubject($subject)
                ->setDescription($description)
                ->setCategory($category)
                ->setCreatedBy($user);

            $em->persist($ticket);
            $em->flush();

            $this->addFlash('success', 'Votre ticket a été créé avec succès.');
            return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
        }

        return $this->render('ticket/new.html.twig', [
            'categories' => $categoryRepo->findActive(),
        ]);
    }

    #[Route('/{id}', name: 'ticket_show', methods: ['GET', 'POST'])]
    public function show(Ticket $ticket, Request $request, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($ticket->getCreatedBy() !== $user) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST') && $ticket->getStatus() === Ticket::STATUS_INFO_COMPLEMENTAIRE) {
            $content = trim($request->request->get('message', ''));
            if ($content !== '') {
                $message = new TicketMessage();
                $message->setContent($content)
                    ->setAuthor($user)
                    ->setTicket($ticket);

                $ticket->setStatus(Ticket::STATUS_PRISE_EN_CHARGE);

                $em->persist($message);
                $em->flush();

                $this->addFlash('success', 'Votre réponse a été envoyée.');
                return $this->redirectToRoute('ticket_show', ['id' => $ticket->getId()]);
            }
        }

        return $this->render('ticket/show.html.twig', [
            'ticket' => $ticket,
        ]);
    }
}
