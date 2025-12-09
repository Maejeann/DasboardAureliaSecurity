<?php

namespace App\Controller;

use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ActivityController extends AbstractController
{
  
    #[Route('/admin/activity', name: 'admin_activity_index', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $repo = $em->getRepository(Activity::class);
        $qb   = $repo->createQueryBuilder('a');


        $username = trim((string) $request->query->get('user', ''));
        $role     = trim((string) $request->query->get('role', ''));
        $action   = trim((string) $request->query->get('action', ''));
        $from     = $request->query->get('from'); 
        $to       = $request->query->get('to');  
        if ($username !== '') {
           
            $qb->andWhere('a.username LIKE :user')
               ->setParameter('user', '%' . $username . '%');
        }

        if ($role !== '') {
         
            $qb->andWhere('a.role = :role')
               ->setParameter('role', $role);
        }

        if ($action !== '') {
            $qb->andWhere('a.action LIKE :action')
               ->setParameter('action', '%' . $action . '%');
        }

        if ($from) {
            try {
                $fromDate = new \DateTimeImmutable($from . ' 00:00:00');
                $qb->andWhere('a.timestamp >= :from')
                   ->setParameter('from', $fromDate);
            } catch (\Throwable $e) {
               
            }
        }

        if ($to) {
            try {
                $toDate = new \DateTimeImmutable($to . ' 23:59:59');
                $qb->andWhere('a.timestamp <= :to')
                   ->setParameter('to', $toDate);
            } catch (\Throwable $e) {
                
            }
        }

        $qb->orderBy('a.timestamp', 'DESC');

    
        $activities = $qb->getQuery()->getResult();

        return $this->render('activity/index.html.twig', [
            'activities' => $activities,
            'filters' => [
                'user'   => $username,
                'role'   => $role,
                'action' => $action,
                'from'   => $from,
                'to'     => $to,
            ],
        ]);
    }

    #[Route('/admin/activity/clear', name: 'admin_activity_clear', methods: ['POST'])]
    public function clearAll(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('clear_activity', $token)) {
            $this->addFlash('error', 'Invalid CSRF token. Action cancelled.');
            return $this->redirectToRoute('admin_activity_index');
        }

        $qb = $em->createQueryBuilder()
            ->delete(Activity::class, 'a');

        try {
            $qb->getQuery()->execute();
            $this->addFlash('success', 'All activities were cleared.');
        } catch (\Throwable $e) {
            $this->addFlash('error', 'Failed to clear activities: ' . $e->getMessage());
        }

        return $this->redirectToRoute('admin_activity_index');
    }
}
