<?php

namespace App\Controller\Admin;

use App\Entity\EmailContact;
use App\Form\EmailContactType;
use App\Repository\EmailContactRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/email-contacts')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class EmailContactController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('', name: 'admin_email_contact_index', methods: ['GET'])]
    public function index(EmailContactRepository $repository): Response
    {
        $contacts = $repository->findBy([], ['type' => 'ASC', 'name' => 'ASC']);

        // Grouper les contacts par type
        $contactsByType = [];
        foreach ($contacts as $contact) {
            $type = $contact->getType();
            if (!isset($contactsByType[$type])) {
                $contactsByType[$type] = [];
            }
            $contactsByType[$type][] = $contact;
        }

        return $this->render('admin/email_contact/index.html.twig', [
            'contactsByType' => $contactsByType,
        ]);
    }

    #[Route('/new', name: 'admin_email_contact_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $contact = new EmailContact();
        $form = $this->createForm(EmailContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contact->setUpdatedAt(new \DateTimeImmutable());
            $em->persist($contact);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.email_contact.created'));
            return $this->redirectToRoute('admin_email_contact_index');
        }

        return $this->render('admin/email_contact/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_email_contact_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EmailContact $contact, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(EmailContactType::class, $contact);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $contact->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.email_contact.updated'));
            return $this->redirectToRoute('admin_email_contact_index');
        }

        return $this->render('admin/email_contact/edit.html.twig', [
            'form' => $form,
            'contact' => $contact,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_email_contact_delete', methods: ['POST'])]
    public function delete(Request $request, EmailContact $contact, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('email_contact_delete_' . $contact->getId(), $request->request->get('_token'))) {
            $em->remove($contact);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.email_contact.deleted'));
        }

        return $this->redirectToRoute('admin_email_contact_index');
    }

    #[Route('/{id}/toggle', name: 'admin_email_contact_toggle', methods: ['POST'])]
    public function toggle(Request $request, EmailContact $contact, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('email_contact_toggle_' . $contact->getId(), $request->request->get('_token'))) {
            $contact->setIsActive(!$contact->isActive());
            $contact->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $statusKey = $contact->isActive() ? 'flash.email_contact.activated' : 'flash.email_contact.deactivated';
            $this->addFlash('success', $this->translator->trans($statusKey));
        }

        return $this->redirectToRoute('admin_email_contact_index');
    }
}
