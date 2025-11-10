<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(): Response
    {
        $user = $this->getUser();
        $roleMessage = 'You are not logged in.'; 

       
        if ($user) {
            $roles = $user->getRoles();

           
            if (in_array('ROLE_ADMIN', $roles, true)) {
                $roleMessage = 'You are logged in as Admin. You have full access.';
            } else {
                $roleMessage = 'You are logged in as Regular User. Limited access granted.';
            }
        }

        return $this->render('dashboard/index.html.twig', [
            'message' => $roleMessage,
        ]);
    }
}
