<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Product;
use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class OrderController extends AbstractController
{
   
    #[Route('/admin/orders', name: 'admin_orders', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $orders = $em->getRepository(Order::class)->findBy(
            [],
            ['createdAt' => 'DESC']
        );

        return $this->render('admin/order.html.twig', [
            'orders' => $orders,
        ]);
    }

  
    #[Route('/admin/new-order', name: 'order_new', methods: ['GET'])]
    public function newOrder(EntityManagerInterface $em): Response
    {
        $products = $em->getRepository(Product::class)->findAll();

        return $this->render('admin/new.html.twig', [
            'products' => $products,
        ]);
    }

   
    #[Route('/store-order', name: 'order_store', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $em): Response
    {
        $name  = trim((string) $request->request->get('name', ''));
        $email = trim((string) $request->request->get('email', ''));
        $total = (string) $request->request->get('total', '0');

        if ($name === '' || $total === '' || (float)$total <= 0) {
            $this->addFlash('error', 'Please fill all required fields and choose at least one product.');
            return $this->redirectToRoute('order_new');
        }

        $order = new Order();
        $order->setCustomerName($name);
        $order->setCustomerEmail($email);
       
        $order->setTotalAmount(number_format((float)$total, 2, '.', ''));
        $order->setStatus('Pending'); 

        $em->persist($order);
        $em->flush(); 

      
        $user     = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $desc = sprintf(
            'Created order #%d for "%s" (%s). Total: %s. Status: %s.',
            $order->getId(),
            $order->getCustomerName(),
            $order->getCustomerEmail() ?: 'no email',
            $order->getTotalAmount(),
            $order->getStatus()
        );

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Order Created');
        $activity->setTarget('order:' . $order->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Order created successfully!');
        return $this->redirectToRoute('admin_orders');
    }

  
    #[Route('/admin/order/{id}/status', name: 'order_status_update', methods: ['POST'])]
    public function updateStatus(
        Order $order,
        Request $request,
        EntityManagerInterface $em
    ): Response {
       
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('order_status' . $order->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token for status update.');
            return $this->redirectToRoute('admin_orders');
        }

        $newStatus = (string) $request->request->get('status', '');
        $allowed   = ['Pending', 'Processing', 'Completed', 'Cancelled'];

        if (!in_array($newStatus, $allowed, true)) {
            $this->addFlash('error', 'Invalid order status selected.');
            return $this->redirectToRoute('admin_orders');
        }

        $oldStatus = $order->getStatus();
        $order->setStatus($newStatus);
        $em->flush();

       
        $user     = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $desc = sprintf(
            'Updated order #%d status: %s → %s.',
            $order->getId(),
            $oldStatus,
            $newStatus
        );

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Order Status Updated');
        $activity->setTarget('order:' . $order->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Order status updated.');
        return $this->redirectToRoute('admin_orders');
    }

  
    #[Route('/admin/order/{id}/delete', name: 'order_delete', methods: ['POST'])]
    public function delete(Order $order, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_order' . $order->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token for delete.');
            return $this->redirectToRoute('admin_orders');
        }

        $orderId      = $order->getId();
        $customerName = $order->getCustomerName();
        $total        = $order->getTotalAmount();

        $em->remove($order);
        $em->flush();

       
        $user     = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $desc = sprintf(
            'Deleted order #%d for "%s" (total %s).',
            $orderId,
            $customerName,
            $total
        );

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Order Deleted');
        $activity->setTarget('order:' . $orderId);
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Order deleted.');
        return $this->redirectToRoute('admin_orders');
    }
}
