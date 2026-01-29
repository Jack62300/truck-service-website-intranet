<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AvatarType;
use App\Form\ChangePasswordType;
use App\Repository\PlanningShiftRepository;
use App\Repository\TicketRepository;
use App\Repository\TimeOffRepository;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ProfileController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('/profile', name: 'app_profile')]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        GoogleAuthenticatorInterface $googleAuthenticator,
        TicketRepository $ticketRepo
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        /* =============================
           CHANGE PASSWORD
           ============================= */
        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            $current = (string) $passwordForm->get('currentPassword')->getData();
            $new = (string) $passwordForm->get('newPassword')->getData();

            if (!$hasher->isPasswordValid($user, $current)) {
                $this->addFlash('danger', $this->translator->trans('flash.password_incorrect'));
            } else {
                $user->setPassword(
                    $hasher->hashPassword($user, $new)
                );

                $em->flush();

                $this->addFlash('success', $this->translator->trans('flash.password_updated'));
                return $this->redirectToRoute('app_profile');
            }
        }

        /* =============================
           AVATAR
           ============================= */
        $avatarForm = $this->createForm(AvatarType::class, $user);
        $avatarForm->handleRequest($request);

        if ($avatarForm->isSubmitted() && $avatarForm->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.avatar_updated'));
            return $this->redirectToRoute('app_profile');
        }

        /* =============================
           2FA – SECRET + QR CODE
           ============================= */

        // Génération du secret UNIQUEMENT s’il est absent
        if (!$user->getGoogleAuthenticatorSecret()) {
            $user->setGoogleAuthenticatorSecret(
                $googleAuthenticator->generateSecret()
            );
            $em->flush();
        }

        // Contenu TOTP (otpauth://...)
        $qrContent = $googleAuthenticator->getQRContent($user);

        // Génération du QR Code (API COMPATIBLE TOUTES VERSIONS)
        $builder = new Builder(
            writer: new PngWriter(),
            data: $qrContent,
            size: 260,
            margin: 10
        );

        $result = $builder->build();
        $qrDataUri = $result->getDataUri();

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'passwordForm' => $passwordForm->createView(),
            'avatarForm' => $avatarForm->createView(),
            'qrDataUri' => $qrDataUri,
            'tickets' => $ticketRepo->findByUser($user),
        ]);
    }

    #[Route('/profile/2fa/enable', name: 'app_profile_2fa_enable', methods: ['POST'])]
    public function enable2fa(
        Request $request,
        EntityManagerInterface $em,
        GoogleAuthenticatorInterface $googleAuthenticator
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        $code = (string) $request->request->get('code', '');

        if (!$googleAuthenticator->checkCode($user, $code)) {
            $this->addFlash('danger', $this->translator->trans('flash.2fa_code_invalid'));
            return $this->redirectToRoute('app_profile');
        }

        $user->setIsTwoFactorEnabled(true);
        $user->setTwoFactorRequired(false);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.2fa_enabled'));
        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/2fa/disable', name: 'app_profile_2fa_disable', methods: ['POST'])]
    public function disable2fa(EntityManagerInterface $em): Response
    {
        /** @var User|null $user */
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        try {
            // 🔒 Règle métier centralisée
            $user->disableTwoFactor();
        } catch (\LogicException) {
            $this->addFlash(
                'danger',
                $this->translator->trans('flash.2fa_required')
            );

            return $this->redirectToRoute('app_profile');
        }

        $em->flush();

        $this->addFlash(
            'success',
            $this->translator->trans('flash.2fa_disabled')
        );

        return $this->redirectToRoute('app_profile');
    }

    /**
     * Planning personnel de l'utilisateur
     */
    #[Route('/profile/planning', name: 'app_profile_planning')]
    public function planning(
        PlanningShiftRepository $shiftRepo,
        TimeOffRepository $timeOffRepo
    ): Response {
        /** @var User|null $user */
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        // Période : 30 jours avant et 60 jours après
        $start = new \DateTimeImmutable('-30 days');
        $end = new \DateTimeImmutable('+60 days');

        $shifts = $shiftRepo->findForAgentBetween($user, $start, $end);
        $timeOffs = $timeOffRepo->findForUserAndPeriod($user, $start, $end);

        // Stats du mois en cours
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $monthStats = $shiftRepo->getMonthlyStats($user, $currentYear, $currentMonth);

        return $this->render('profile/planning.html.twig', [
            'user' => $user,
            'shifts' => $shifts,
            'timeOffs' => $timeOffs,
            'monthStats' => $monthStats,
            'currentMonth' => $currentMonth,
            'currentYear' => $currentYear,
        ]);
    }
}
