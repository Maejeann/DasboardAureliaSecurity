<?php

namespace App\Controller;

use App\Entity\Stock;
use App\Entity\Product;
use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class StockController extends AbstractController
{
   
    #[Route('/admin/stocks', name: 'admin_stocks', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $products = $em->getRepository(Product::class)->findAll();

        return $this->render('admin/stocks.html.twig', [
            'products' => $products,
        ]);
    }

    
    private function setProductStock(Product $product, int $quantity, EntityManagerInterface $em): void
    {
        $stockRepo = $em->getRepository(Stock::class);

        
        $existingStocks = $stockRepo->findBy(['product' => $product]);

        if (!empty($existingStocks)) {
            /** @var Stock $main */
            $main = array_shift($existingStocks);
            $main->setQuantity($quantity);

           
            foreach ($existingStocks as $extra) {
                $em->remove($extra);
            }
        } else {
           
            $stock = new Stock();
            $stock->setProduct($product);
            $stock->setQuantity($quantity);
            $em->persist($stock);
        }
    }

 
    #[Route('/stock/add', name: 'stock_add', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('stock_form', $token)) {
            $this->addFlash('error', 'Invalid form submission.');
            return $this->redirectToRoute('admin_stocks');
        }

        $productId = $request->request->get('product');
        $quantity  = (int) $request->request->get('quantity');

        $product = $em->getRepository(Product::class)->find($productId);
        if (!$product) {
            $this->addFlash('error', 'Product not found.');
            return $this->redirectToRoute('admin_stocks');
        }

        
        $stockRepo = $em->getRepository(Stock::class);
        $hadStock  = (bool) $stockRepo->findOneBy(['product' => $product]);
       
        $this->setProductStock($product, $quantity, $em);
        $em->flush();       

       
        $user     = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $actionText = $hadStock ? 'Stock Updated' : 'Stock Created';

        $desc = sprintf(
            '%s for product "%s" (ID %d). New quantity: %d.',
            $actionText,
            $product->getName(),
            $product->getId(),
            $quantity
        );

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction($actionText);
        $activity->setTarget('product:' . $product->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Stock updated.');
        return $this->redirectToRoute('admin_stocks');
    }

   
    #[Route('/stock/{id}/delete', name: 'stock_delete', methods: ['POST'])]
    public function delete(Stock $stock, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_stock' . $stock->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('admin_stocks');
        }

        // Build description BEFORE removing
        $product = $stock->getProduct();
        $productName = $product ? $product->getName() : 'Unknown product';
        $productId   = $product ? $product->getId()   : 0;

        $desc = sprintf(
            'Deleted stock entry ID %d for product "%s" (ID %d). Quantity was %d.',
            $stock->getId(),
            $productName,
            $productId,
            $stock->getQuantity()
        );

        $stockId = $stock->getId();

        $em->remove($stock);
        $em->flush();   

        $user     = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Stock Deleted');
        $activity->setTarget('stock:' . $stockId);
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Stock entry deleted.');
        return $this->redirectToRoute('admin_stocks');
    }

    #[Route('/admin/edit_stocks/{id}', name: 'edit_stocks', methods: ['GET', 'POST'])]
    public function editStocks(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $token = $request->request->get('_token');
            if (!$this->isCsrfTokenValid('edit_stocks_' . $product->getId(), $token)) {
                $this->addFlash('error', 'Invalid CSRF token.');
                return $this->redirectToRoute('admin_stocks');
            }

            $quantity = (int) $request->request->get('quantity');

           
            $stockRepo  = $em->getRepository(Stock::class);
            $existing   = $stockRepo->findOneBy(['product' => $product]);
            $oldQty     = $existing ? $existing->getQuantity() : 0;

           
            $this->setProductStock($product, $quantity, $em);
            $em->flush();

            $user     = $this->getUser();
            $username = $user ? $user->getUserIdentifier() : 'system';
            $roles    = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

            $desc = sprintf(
                'Updated stock for product "%s" (ID %d). Quantity: %d → %d.',
                $product->getName(),
                $product->getId(),
                $oldQty,
                $quantity
            );

            $activity = new Activity();
            $activity->setUsername($username);
            $activity->setRole($roles[0] ?? 'ROLE_USER');
            $activity->setAction('Stock Updated');
            $activity->setTarget('product:' . $product->getId());
            $activity->setDescription($desc);

            $em->persist($activity);
            $em->flush();

            $this->addFlash('success', 'Stock updated.');
            return $this->redirectToRoute('admin_stocks');
        }

        return $this->render('admin/edit_stocks.html.twig', [
            'product' => $product,
        ]);
    }
}
