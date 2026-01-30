<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Security\Permission;
use App\Security\RolePermissionMapper;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/users')]
#[IsGranted(Permission::ADMIN_USERS_VIEW)]
class UserAdminController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator
    ) {}

    /**
     * Liste + recherche + pagination
     */
    #[Route('', name: 'admin_users_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $repo): Response
    {
        $this->denyAccessUnlessGranted(Permission::ADMIN_USERS_VIEW);

        $q = trim((string) $request->query->get('q', ''));
        $active = $request->query->get('active');

        $page  = max(1, (int) $request->query->get('page', 1));
        $limit = 30;

        $activeFilter = null;
        if ($active === '1') {
            $activeFilter = true;
        } elseif ($active === '0') {
            $activeFilter = false;
        }

        $data = $repo->searchPaginated(
            $q,
            $activeFilter,
            $page,
            $limit
        );

        return $this->render('admin/users/index.html.twig', [
            'users'  => $data['items'],
            'page'   => $data['page'],
            'pages'  => $data['pages'],
            'total'  => $data['total'],
            'q'      => $q,
            'active' => $active,
        ]);
    }

    /**
     * Création utilisateur
     */
    #[Route('/new', name: 'admin_users_new', methods: ['GET','POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ADMIN_USERS_VIEW);

        $user = new User();
        $user->setRoles(['ROLE_USER']);
        $user->setIsActive(true);

        $form = $this->createForm(UserType::class, $user, [
            'admin_mode' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $plainPassword = $form->get('password')->getData();
            if (!$plainPassword) {
                $this->addFlash('danger', $this->translator->trans('flash.password_required'));
                return $this->render('admin/users/new.html.twig', [
                    'form' => $form->createView(),
                ]);
            }

            $user->setPassword(
                $hasher->hashPassword($user, $plainPassword)
            );

            // Gérer les permissions manuellement (le template utilise des checkboxes personnalisées)
            $submittedPermissions = $request->request->all('user')['permissions'] ?? [];

            // Filtrer: ne garder que les permissions explicites (pas celles du rôle)
            $rolePermissions = RolePermissionMapper::getPermissionsForRoles($user->getRoles());
            $validPermissions = array_keys(Permission::getAll());

            $explicitPermissions = [];
            foreach ($submittedPermissions as $perm) {
                // Vérifier que la permission existe et n'est pas déjà accordée par le rôle
                if (in_array($perm, $validPermissions, true) && !in_array($perm, $rolePermissions, true)) {
                    $explicitPermissions[] = $perm;
                }
            }

            $user->setPermissions($explicitPermissions);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Édition utilisateur
     */
    #[Route('/{id}/edit', name: 'admin_users_edit', methods: ['GET','POST'])]
    public function edit(
        User $user,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ADMIN_USERS_VIEW);

        $form = $this->createForm(UserType::class, $user, [
            'admin_mode' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $plainPassword = $form->get('password')->getData();
            if ($plainPassword) {
                $user->setPassword(
                    $hasher->hashPassword($user, $plainPassword)
                );
            }

            // Gérer les permissions manuellement (le template utilise des checkboxes personnalisées)
            $submittedPermissions = $request->request->all('user')['permissions'] ?? [];

            // Filtrer: ne garder que les permissions explicites (pas celles du rôle)
            $rolePermissions = RolePermissionMapper::getPermissionsForRoles($user->getRoles());
            $validPermissions = array_keys(Permission::getAll());

            $explicitPermissions = [];
            foreach ($submittedPermissions as $perm) {
                // Vérifier que la permission existe et n'est pas déjà accordée par le rôle
                if (in_array($perm, $validPermissions, true) && !in_array($perm, $rolePermissions, true)) {
                    $explicitPermissions[] = $perm;
                }
            }

            $user->setPermissions($explicitPermissions);

            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Activation / désactivation utilisateur
     */
    #[Route('/{id}/toggle', name: 'admin_users_toggle', methods: ['POST'])]
    public function toggle(
        User $user,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ADMIN_USERS_VIEW);

        if (
            !$this->isCsrfTokenValid(
                'toggle_user_' . $user->getId(),
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException();
        }

        if ($user === $this->getUser()) {
            $this->addFlash(
                'danger',
                $this->translator->trans('flash.cannot_block_self')
            );
            return $this->redirectToRoute('admin_users_index');
        }

        if (in_array('ROLE_DEV', $user->getRoles(), true)) {
            $this->addFlash('danger', 'Les comptes développeur ne peuvent pas être modifiés.');
            return $this->redirectToRoute('admin_users_index');
        }

        $user->setIsActive(!$user->isActive());
        $em->flush();

        $this->addFlash(
            'success',
            $user->isActive()
                ? $this->translator->trans('flash.user_reactivated')
                : $this->translator->trans('flash.user_blocked')
        );

        return $this->redirectToRoute('admin_users_index');
    }

    /**
     * Réinitialisation du 2FA d'un utilisateur
     * Force l'utilisateur à reconfigurer son authentification à deux facteurs
     */
    #[Route('/{id}/reset-2fa', name: 'admin_users_reset_2fa', methods: ['POST'])]
    public function reset2fa(
        User $user,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ADMIN_USERS_VIEW);

        // Vérification du token CSRF
        if (
            !$this->isCsrfTokenValid(
                'reset_2fa_' . $user->getId(),
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Empêcher de modifier un compte dev
        if (in_array('ROLE_DEV', $user->getRoles(), true)) {
            $this->addFlash('danger', 'Les comptes développeur ne peuvent pas être modifiés.');
            return $this->redirectToRoute('admin_users_index');
        }

        // Empêcher de réinitialiser son propre 2FA
        if ($user === $this->getUser()) {
            $this->addFlash(
                'danger',
                $this->translator->trans('flash.cannot_reset_own_2fa')
            );
            return $this->redirectToRoute('admin_users_index');
        }

        // Réinitialisation du 2FA
        $user->resetTwoFactor();
        $em->flush();

        $this->addFlash(
            'success',
            $this->translator->trans('flash.2fa_reset', [
                '%name%' => $user->getPrenom() . ' ' . $user->getNom()
            ])
        );

        return $this->redirectToRoute('admin_users_index');
    }
}
