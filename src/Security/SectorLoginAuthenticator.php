<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractLoginFormAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\CsrfTokenBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\SecurityRequestAttributes;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

class SectorLoginAuthenticator extends AbstractLoginFormAuthenticator
{
    use TargetPathTrait;

    public const LOGIN_ROUTE = 'app_login';

    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function authenticate(Request $request): Passport
    {
        $email = trim($request->request->get('_username', ''));
        $password = $request->request->get('_password', '');
        $sector = $request->request->get('_sector', 'exploitation');
        $csrfToken = $request->request->get('_csrf_token', '');

        $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $email);
        $request->getSession()->set('_last_sector', $sector);
        $request->getSession()->set('_pending_sector', $sector);

        return new Passport(
            new UserBadge($email),
            new PasswordCredentials($password),
            [
                new CsrfTokenBadge('authenticate', $csrfToken),
                new RememberMeBadge(),
            ]
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $sector = $request->getSession()->get('_pending_sector', 'exploitation');

        /** @var User $user */
        $user = $token->getUser();

        // Vérifier l'accès au secteur APRÈS l'authentification réussie
        if (!$user->canAccessSector($sector)) {
            // Déconnecter l'utilisateur
            $request->getSession()->invalidate();
            $sectorLabel = User::SECTORS[$sector] ?? $sector;
            $request->getSession()->set('_last_sector', $sector);
            $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $user->getEmail());
            $request->getSession()->getFlashBag()->add('error', sprintf('Vous n\'avez pas accès au secteur "%s".', $sectorLabel));
            return new RedirectResponse($this->urlGenerator->generate(self::LOGIN_ROUTE));
        }

        $request->getSession()->set('current_sector', $sector);
        $request->getSession()->remove('_pending_sector');

        // Mettre à jour lastLoginAt
        $user->setLastLoginAt(new \DateTimeImmutable());
        $user->setLastActivityAt(new \DateTimeImmutable());
        $this->entityManager->flush();

        if ($targetPath = $this->getTargetPath($request->getSession(), $firewallName)) {
            return new RedirectResponse($targetPath);
        }

        // Redirection selon le secteur
        return match ($sector) {
            User::SECTOR_SECURITE => new RedirectResponse($this->urlGenerator->generate('app_home_security')),
            User::SECTOR_ADMINISTRATION => new RedirectResponse($this->urlGenerator->generate('admin_dashboard')),
            default => new RedirectResponse($this->urlGenerator->generate('app_home')),
        };
    }

    protected function getLoginUrl(Request $request): string
    {
        return $this->urlGenerator->generate(self::LOGIN_ROUTE);
    }
}
