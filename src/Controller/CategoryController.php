<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\Product;
use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class CategoryController extends AbstractController
{
    // Show all products and categories in categories admin page
    #[Route('/admin/categories', name: 'admin_categories', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $products   = $em->getRepository(Product::class)->findAll();
        $categories = $em->getRepository(Category::class)->findAll();

        return $this->render('admin/categories.html.twig', [
            'products'    => $products,
            'categories'  => $categories,
        ]);
    }

    // Remove category from a product (doesn't delete product or category)
    #[Route('/category/{id}/delete', name: 'category_delete', methods: ['POST'])]
    public function delete(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_category' . $product->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('admin_categories');
        }

        $oldCategory = $product->getCategory();
        $product->setCategory(null);
        $em->flush();

        $user = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        if ($oldCategory) {
            $desc = sprintf(
                'Removed category "%s" from product "%s" (ID %d).',
                $oldCategory->getName(),
                $product->getName(),
                $product->getId()
            );
        } else {
            $desc = sprintf(
                'Removed category from product "%s" (ID %d), which previously had no category.',
                $product->getName(),
                $product->getId()
            );
        }

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Category Deleted');
        $activity->setTarget('product:' . $product->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Category Deleted.');
        return $this->redirectToRoute('admin_categories');
    }

    // Assign a NEW category to a product or create category if not exists
    #[Route('/category/add', name: 'category_add', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('category_form', $token)) {
            $this->addFlash('error', 'Invalid form submission.');
            return $this->redirectToRoute('admin_categories');
        }

        $productId    = $request->request->get('product');
        $categoryName = trim((string) $request->request->get('category'));

        $product = $em->getRepository(Product::class)->find($productId);
        if (!$product) {
            $this->addFlash('error', 'Product not found.');
            return $this->redirectToRoute('admin_categories');
        }

        $category     = $em->getRepository(Category::class)->findOneBy(['name' => $categoryName]);
        $newlyCreated = false;

        if (!$category) {
            $category = new Category();
            $category->setName($categoryName);
            $em->persist($category);
            $em->flush(); // ensure ID is set
            $newlyCreated = true;
        }

        $oldCategory = $product->getCategory();
        $product->setCategory($category);
        $em->flush();

     
        $user = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        if ($newlyCreated) {
            $action = 'Category Created & Assigned';
            $desc = sprintf(
                'Created new category "%s" (ID %d) and assigned it to product "%s" (ID %d).',
                $category->getName(),
                $category->getId(),
                $product->getName(),
                $product->getId()
            );
        } else {
            $action = 'Category Assigned';
            $desc = sprintf(
                'Assigned existing category "%s" (ID %d) to product "%s" (ID %d). Previous category: %s.',
                $category->getName(),
                $category->getId(),
                $product->getName(),
                $product->getId(),
                $oldCategory
                    ? sprintf('"%s" (ID %d)', $oldCategory->getName(), $oldCategory->getId())
                    : 'none'
            );
        }

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction($action);
        $activity->setTarget('product:' . $product->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Category Assigned');
        return $this->redirectToRoute('admin_categories');
    }

   
    #[Route('/admin/edit_category/{id}', name: 'category_edit', methods: ['GET', 'POST'])]
    public function edit(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        
        $allCategories = ['Jewelry', 'Makeup', 'Skincare'];

        if ($request->isMethod('POST')) {
            $token = $request->request->get('_token');
            if (!$this->isCsrfTokenValid('edit_category_' . $product->getId(), $token)) {
                $this->addFlash('error', 'Invalid CSRF token.');
                return $this->redirectToRoute('admin_categories');
            }

            $categoryName = trim((string) $request->request->get('category'));
            $category     = $em->getRepository(Category::class)->findOneBy(['name' => $categoryName]);
            $created      = false;

            if (!$category) {
                $category = new Category();
                $category->setName($categoryName);
                $em->persist($category);
                $em->flush();
                $created = true;
            }

            $oldCategory = $product->getCategory();
            $product->setCategory($category);
            $em->flush();

           
            $user = $this->getUser();
            $username = $user ? $user->getUserIdentifier() : 'system';
            $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

            if ($created) {
                $action = 'Category Created & Set';
                $desc = sprintf(
                    'Created category "%s" (ID %d) and set it for product "%s" (ID %d).',
                    $category->getName(),
                    $category->getId(),
                    $product->getName(),
                    $product->getId()
                );
            } else {
                $action = 'Category Updated';
                $desc = sprintf(
                    'Updated category for product "%s" (ID %d): %s → "%s" (ID %d).',
                    $product->getName(),
                    $product->getId(),
                    $oldCategory
                        ? sprintf('"%s" (ID %d)', $oldCategory->getName(), $oldCategory->getId())
                        : 'none',
                    $category->getName(),
                    $category->getId()
                );
            }

            $activity = new Activity();
            $activity->setUsername($username);
            $activity->setRole($roles[0] ?? 'ROLE_USER');
            $activity->setAction($action);
            $activity->setTarget('product:' . $product->getId());
            $activity->setDescription($desc);

            $em->persist($activity);
            $em->flush();

            $this->addFlash('success', 'Category Updated.');
            return $this->redirectToRoute('admin_categories');
        }

        return $this->render('admin/edit_category.html.twig', [
            'product'     => $product,
            'categories'  => $allCategories,
        ]);
    }
}
