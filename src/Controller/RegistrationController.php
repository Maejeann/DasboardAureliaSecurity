<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Activity;
use App\Form\RegistrationFormType;
use App\Security\LoginAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
        EntityManagerInterface $em
    ): Response {
       
        if ($security->getUser()) {
            return $this->redirectToRoute('app_dashboard');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

      
        if ($form->isSubmitted() && $form->isValid()) {

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

           
            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

          
            $user->setRoles(['ROLE_USER']);

            $em->persist($user);
            $em->flush(); 


            $desc = sprintf(
                'New user registered: "%s". Role: %s',
                $user->getUserIdentifier(),
                implode(', ', $user->getRoles())
            );

            $activity = new Activity();
            $activity->setUsername($user->getUserIdentifier());
            $activity->setRole($user->getRoles()[0] ?? 'ROLE_USER');
            $activity->setAction('User Registered');
            $activity->setTarget('user:' . $user->getId());
            $activity->setDescription($desc);

            $em->persist($activity);
            $em->flush();

            $this->addFlash('success', 'Registration successful! Welcome to Aurelia Allure');

            return $security->login($user, LoginAuthenticator::class, 'main');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
