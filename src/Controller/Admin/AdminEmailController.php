<?php

namespace App\Controller\Admin;

use App\Entity\SentEmail;
use App\Form\AdminEmailType;
use App\Repository\SentEmailRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Environment;

#[Route('/admin/emails')]
#[IsGranted('ROLE_ADMIN')]
class AdminEmailController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private SentEmailRepository $sentEmailRepository,
        private UserRepository $userRepository,
        private MailerInterface $mailer,
        private Environment $twig,
        private string $mailerFrom
    ) {}

    #[Route('', name: 'admin_email_index')]
    public function index(): Response
    {
        $emails = $this->sentEmailRepository->findAllOrderedByDate();

        return $this->render('admin/email/index.html.twig', [
            'emails' => $emails,
        ]);
    }

    #[Route('/nouveau', name: 'admin_email_new')]
    public function new(Request $request): Response
    {
        $sentEmail = new SentEmail();
        $form = $this->createForm(AdminEmailType::class, $sentEmail);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Parse recipients
            $recipientsString = $form->get('recipients')->getData();
            $recipients = array_filter(array_map('trim', explode(',', $recipientsString)));

            // Validate emails
            $validRecipients = [];
            $invalidRecipients = [];
            foreach ($recipients as $email) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $validRecipients[] = $email;
                } else {
                    $invalidRecipients[] = $email;
                }
            }

            if (empty($validRecipients)) {
                $this->addFlash('error', 'Aucune adresse email valide trouvée.');
                $users = $this->userRepository->findBy(['isActive' => true], ['nom' => 'ASC', 'prenom' => 'ASC']);
                return $this->render('admin/email/new.html.twig', [
                    'form' => $form,
                    'templates' => SentEmail::TEMPLATES,
                    'users' => $users,
                ]);
            }

            if (!empty($invalidRecipients)) {
                $this->addFlash('warning', 'Adresses ignorées (invalides): ' . implode(', ', $invalidRecipients));
            }

            // Handle attachments
            $attachmentFiles = $form->get('attachments')->getData();
            $attachments = [];
            $uploadDir = $this->getParameter('kernel.project_dir') . '/var/email_attachments';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if ($attachmentFiles) {
                foreach ($attachmentFiles as $file) {
                    if ($file instanceof UploadedFile) {
                        $filename = uniqid() . '_' . $file->getClientOriginalName();
                        $file->move($uploadDir, $filename);
                        $attachments[] = [
                            'filename' => $file->getClientOriginalName(),
                            'path' => $uploadDir . '/' . $filename,
                        ];
                    }
                }
            }

            // Set data
            $sentEmail->setRecipients($validRecipients);
            $sentEmail->setAttachments($attachments);
            $sentEmail->setSentBy($this->getUser());
            $sentEmail->setSentAt(new \DateTimeImmutable());

            // Collect extra fields based on template
            $extraData = [];
            $template = $sentEmail->getTemplate();

            if ($template === 'convocation') {
                $extraData['convocationDate'] = $form->get('convocationDate')->getData();
                $extraData['convocationTime'] = $form->get('convocationTime')->getData();
                $extraData['convocationPerson'] = $form->get('convocationPerson')->getData();
            } elseif ($template === 'reunion') {
                $extraData['reunionDate'] = $form->get('reunionDate')->getData();
                $extraData['reunionTime'] = $form->get('reunionTime')->getData();
                $extraData['reunionLocation'] = $form->get('reunionLocation')->getData();
            } elseif ($template === 'note_service') {
                $extraData['noteServiceContent'] = $form->get('noteServiceContent')->getData();
                // Generate unique ID: TWV-NS followed by 7 digits
                $extraData['noteServiceId'] = 'TWV-NS' . str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
            }

            // Send emails
            $successCount = 0;
            $failCount = 0;
            $errors = [];

            foreach ($validRecipients as $recipient) {
                try {
                    $htmlContent = $this->renderEmailTemplate(
                        $sentEmail->getTemplate(),
                        $sentEmail->getSubject(),
                        $sentEmail->getContent(),
                        $extraData
                    );

                    $email = (new Email())
                        ->from($this->mailerFrom)
                        ->to($recipient)
                        ->subject($sentEmail->getSubject())
                        ->html($htmlContent);

                    // Add attachments
                    foreach ($attachments as $attachment) {
                        $email->attachFromPath($attachment['path'], $attachment['filename']);
                    }

                    $this->mailer->send($email);
                    $successCount++;
                } catch (\Exception $e) {
                    $failCount++;
                    $errors[] = $recipient . ': ' . $e->getMessage();
                }
            }

            // Update sent email record
            $sentEmail->setSuccessCount($successCount);
            $sentEmail->setFailCount($failCount);

            if ($failCount > 0 && $successCount === 0) {
                $sentEmail->setStatus('failed');
                $sentEmail->setErrorMessage(implode("\n", $errors));
            } elseif ($failCount > 0) {
                $sentEmail->setStatus('partial');
                $sentEmail->setErrorMessage(implode("\n", $errors));
            } else {
                $sentEmail->setStatus('sent');
            }

            $this->em->persist($sentEmail);
            $this->em->flush();

            if ($successCount > 0) {
                $this->addFlash('success', sprintf(
                    'Email envoyé avec succès à %d destinataire(s).',
                    $successCount
                ));
            }

            if ($failCount > 0) {
                $this->addFlash('error', sprintf(
                    'Échec d\'envoi pour %d destinataire(s). Erreurs: %s',
                    $failCount,
                    implode(' | ', $errors)
                ));
            }

            return $this->redirectToRoute('admin_email_index');
        }

        $users = $this->userRepository->findBy(['isActive' => true], ['nom' => 'ASC', 'prenom' => 'ASC']);

        return $this->render('admin/email/new.html.twig', [
            'form' => $form,
            'templates' => SentEmail::TEMPLATES,
            'users' => $users,
        ]);
    }

    #[Route('/{id}', name: 'admin_email_show', requirements: ['id' => '\d+'])]
    public function show(SentEmail $email): Response
    {
        return $this->render('admin/email/show.html.twig', [
            'email' => $email,
        ]);
    }

    #[Route('/{id}/preview', name: 'admin_email_preview', requirements: ['id' => '\d+'])]
    public function preview(SentEmail $email): Response
    {
        $html = $this->renderEmailTemplate(
            $email->getTemplate(),
            $email->getSubject(),
            $email->getContent()
        );

        return new Response($html);
    }

    private function renderEmailTemplate(string $template, string $subject, string $content, array $extraData = []): string
    {
        return $this->twig->render('admin/email/templates/' . $template . '.html.twig', array_merge([
            'subject' => $subject,
            'content' => $content,
        ], $extraData));
    }
}
