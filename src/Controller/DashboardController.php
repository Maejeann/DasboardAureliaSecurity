<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Stock;
use App\Entity\Order;
use App\Entity\Activity;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
    
        $categories = $em->getRepository(Category::class)->findAll();

        $category_chart_labels = [];
        $category_chart_data   = [];

        foreach ($categories as $category) {
            $category_chart_labels[] = $category->getName();
            $category_chart_data[]   = count($category->getProducts());
        }

        $now          = new \DateTimeImmutable('now');
        $startOfMonth = $now->modify('first day of this month')->setTime(0, 0, 0);
        $endOfMonth   = $now->modify('last day of this month')->setTime(23, 59, 59);

        $qb = $em->createQueryBuilder();
        $qb->select('o')
            ->from(Order::class, 'o')
            ->where('o.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $startOfMonth)
            ->setParameter('end', $endOfMonth);

   
        $ordersThisMonth = $qb->getQuery()->getResult();

     
        $weeklyTotals = [0, 0, 0, 0];

        foreach ($ordersThisMonth as $order) {
            if (!$order->getCreatedAt()) {
                continue;
            }

            $day  = (int) $order->getCreatedAt()->format('j'); 
            $week = intdiv($day - 1, 7);                       

            if ($week > 3) {
                $week = 3; 
            }

            $weeklyTotals[$week] += (float) $order->getTotalAmount();
        }

        $sales_chart_labels = ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
        $sales_chart_data   = array_map(
            static fn ($v) => round($v, 2),
            $weeklyTotals
        );

        $products_count   = $em->getRepository(Product::class)->count([]);
        $categories_count = count($categories);

        $stock_count = (int) $em->createQuery(
            'SELECT COALESCE(SUM(s.quantity), 0) FROM App\Entity\Stock s'
        )->getSingleScalarResult();

        $recent_activities = $em->getRepository(Activity::class)
            ->createQueryBuilder('a')
            ->orderBy('a.timestamp', 'DESC')
            ->setMaxResults(10)
            ->getQuery()
            ->getResult();

     
        $users       = $em->getRepository(User::class)->findAll();
        $users_count = count($users);

        $staff_count = 0;
        foreach ($users as $u) {
            if (in_array('ROLE_STAFF', $u->getRoles(), true)) {
                $staff_count++;
            }
        }

        return $this->render('dashboard/index.html.twig', [
            'category_chart_labels' => $category_chart_labels,
            'category_chart_data'   => $category_chart_data,

            'sales_chart_labels'    => $sales_chart_labels,
            'sales_chart_data'      => $sales_chart_data,

            'products_count'        => $products_count,
            'categories_count'      => $categories_count,
            'stock_count'           => $stock_count,

            'recent_activities'     => $recent_activities,
            'users_count'           => $users_count,
            'staff_count'           => $staff_count,
        ]);
    }
}
