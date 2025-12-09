<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Activity;
use App\Form\UserAdminType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/users')]
class UserController extends AbstractController
{
    #[Route('', name: 'admin_users_index')]
    public function index(UserRepository $userRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/users.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_users_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $user = new User();
        $form = $this->createForm(UserAdminType::class, $user, [
            'is_edit'      => false,
            'current_role' => 'ROLE_USER',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            
            $role = $form->get('role')->getData() ?? 'ROLE_USER';
            $user->setRoles([$role]);

           
            $plainPassword = $form->get('plainPassword')->getData();
            $hashed        = $passwordHasher->hashPassword($user, $plainPassword);
            $user->setPassword($hashed);

            $em->persist($user);

          
            $this->logActivity(
                $em,
                'user_create',
                sprintf(
                    "Created user '%s' with role %s",
                    $user->getUserIdentifier(),
                    $role
                )
            );

            $em->flush();

            $this->addFlash('success', 'User created successfully.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/user_form.html.twig', [
            'form'       => $form,
            'is_edit'    => false,
            'userEntity' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_users_edit')]
    public function edit(
        User $user,
        Request $request,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $currentRoles = $user->getRoles();
        $primaryRole  = $currentRoles[0] ?? 'ROLE_USER';

        $form = $this->createForm(UserAdminType::class, $user, [
            'is_edit'      => true,
            'current_role' => $primaryRole,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
         
            $role = $form->get('role')->getData() ?? $primaryRole;
            $user->setRoles([$role]);

         
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $hashed = $passwordHasher->hashPassword($user, $plainPassword);
                $user->setPassword($hashed);
            }

          
            $this->logActivity(
                $em,
                'user_edit',
                sprintf(
                    "Updated user '%s'. New role: %s%s",
                    $user->getUserIdentifier(),
                    $role,
                    $plainPassword ? ' (password reset)' : ''
                )
            );

            $em->flush();

            $this->addFlash('success', 'User updated successfully.');

            return $this->redirectToRoute('admin_users_index');
        }

        return $this->render('admin/user_form.html.twig', [
            'form'       => $form,
            'is_edit'    => true,
            'userEntity' => $user,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_users_delete', methods: ['POST'])]
    public function delete(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

       
        if ($user === $this->getUser()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('admin_users_index');
        }

        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_user_'.$user->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('admin_users_index');
        }

        $identifier = $user->getUserIdentifier();
        $roles      = implode(', ', $user->getRoles());

        $em->remove($user);

        $this->logActivity(
            $em,
            'user_delete',
            sprintf(
                "Deleted user '%s' (roles: %s)",
                $identifier,
                $roles
            )
        );

        $em->flush();

        $this->addFlash('success', 'User deleted successfully.');

        return $this->redirectToRoute('admin_users_index');
    }

 
    private function logActivity(EntityManagerInterface $em, string $action, string $description): void
    {
        $activity = new Activity();

       
        $activity->setAction($action);
        $activity->setDescription($description);

        
        $actor = $this->getUser();
        if ($actor) {
            $activity->setUsername($actor->getUserIdentifier());
            $roles = $actor->getRoles();
            $activity->setRole($roles[0] ?? 'ROLE_USER');
        } else {
          
            $activity->setUsername('system');
            $activity->setRole('ROLE_SYSTEM');
        }

        $em->persist($activity);
       
    }
}
