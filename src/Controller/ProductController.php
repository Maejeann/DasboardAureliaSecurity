<?php
namespace App\Controller;

use App\Entity\Product;
use App\Entity\Activity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class ProductController extends AbstractController
{
   
    #[Route('/admin/products', name: 'admin_products', methods: ['GET'])]
    public function list(EntityManagerInterface $em): Response
    {
        $products = $em->getRepository(Product::class)->findAll();

        return $this->render('admin/products.html.twig', [
            'products' => $products,
        ]);
    }

  
    #[Route('/product/add', name: 'product_add', methods: ['POST'])]
    public function add(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('product_form', $token)) {
            $this->addFlash('error', 'Invalid form submission.');
            return $this->redirectToRoute('admin_products');
        }

        $name        = trim($request->request->get('name', ''));
        $description = trim($request->request->get('description', ''));
        $price       = (float) $request->request->get('price', '0');

        if ($name === '') {
            $this->addFlash('error', 'Name is required.');
            return $this->redirectToRoute('admin_products');
        }

        $product = new Product();
        $product->setName($name);
        $product->setDescription($description);
        $product->setPrice($price);

     
        $imageFile = $request->files->get('image');
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename     = $slugger->slug($originalFilename);
            $extension        = pathinfo($imageFile->getClientOriginalName(), PATHINFO_EXTENSION);
            $newFilename      = $safeFilename . '-' . uniqid() . '.' . $extension;

            try {
                $uploadDir = $this->getParameter('product_images_directory');
                $imageFile->move($uploadDir, $newFilename);
                $product->setImage('uploads/products/' . $newFilename);
            } catch (FileException $e) {
                $this->addFlash('error', 'Failed to upload image.');
                return $this->redirectToRoute('admin_products');
            }
        } else {
           
            $product->setImage('images/fallback.png');
        }

        $em->persist($product);
        $em->flush();    

      
        $user = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $desc = sprintf(
            'Created product "%s". Price: %.2f. Image: %s',
            $product->getName(),
            $product->getId(),
            $product->getPrice(),
            $product->getImage()
        );

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Product Created');
        $activity->setTarget('product:' . $product->getId());
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Product added.');
        return $this->redirectToRoute('admin_products');
    }

    #[Route('/product/{id}/edit', name: 'product_edit', methods: ['GET','POST'])]
    public function edit(Product $product, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($request->isMethod('POST')) {
            $name        = trim($request->request->get('name', ''));
            $description = trim($request->request->get('description', ''));
            $price       = (float) $request->request->get('price', '0');

            if ($name === '') {
                $this->addFlash('error', 'Name is required.');
                return $this->redirectToRoute('product_edit', ['id' => $product->getId()]);
            }

           
            $oldName  = $product->getName();
            $oldPrice = $product->getPrice();
            $oldImage = $product->getImage();

            $product->setName($name);
            $product->setDescription($description);
            $product->setPrice($price);

          
            $imageFile = $request->files->get('image');
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename     = $slugger->slug($originalFilename);
                $extension        = pathinfo($imageFile->getClientOriginalName(), PATHINFO_EXTENSION);
                $newFilename      = $safeFilename . '-' . uniqid() . '.' . $extension;

                try {
                    $uploadDir = $this->getParameter('product_images_directory');
                    $imageFile->move($uploadDir, $newFilename);
                    $product->setImage('uploads/products/' . $newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Failed to upload new image.');
                    return $this->redirectToRoute('product_edit', ['id' => $product->getId()]);
                }
            }
          

            $em->flush();

           
            $user = $this->getUser();
            $username = $user ? $user->getUserIdentifier() : 'system';
            $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

            $desc = sprintf(
                'Updated product "%s". Name: "%s" → "%s"; Price: %.2f → %.2f; Image: %s → %s',
                $product->getName(),
                $product->getId(),
                $oldName,
                $product->getName(),
                $oldPrice,
                $product->getPrice(),
                $oldImage,
                $product->getImage()
            );

            $activity = new Activity();
            $activity->setUsername($username);
            $activity->setRole($roles[0] ?? 'ROLE_USER');
            $activity->setAction('Product Updated');
            $activity->setTarget('product:' . $product->getId());
            $activity->setDescription($desc);

            $em->persist($activity);
            $em->flush();

            $this->addFlash('success', 'Product updated successfully!');
            return $this->redirectToRoute('admin_products');
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
        ]);
    }

   
    #[Route('/addproduct', name: 'add_product', methods: ['GET'])]
    public function showAddForm(): Response
    {
        return $this->render('admin/add_product.html.twig');
    }

    
    #[Route('/product/{id}/delete', name: 'product_delete', methods: ['POST'])]
    public function delete(Product $product, Request $request, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete' . $product->getId(), $token)) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('admin_products');
        }

     
        $category = $product->getCategory();

        $desc = sprintf(
            'Deleted product "%s". Price: %.2f. Image: %s. Category: %s',
            $product->getName(),
            $product->getId(),
            $product->getPrice(),
            $product->getImage(),
            $category
                ? sprintf('"%s"', $category->getName(), $category->getId())
                : 'none'
        );

        $productId = $product->getId();

        $em->remove($product);
        $em->flush();

      
        $user = $this->getUser();
        $username = $user ? $user->getUserIdentifier() : 'system';
        $roles = $user ? $user->getRoles() : ['ROLE_SYSTEM'];

        $activity = new Activity();
        $activity->setUsername($username);
        $activity->setRole($roles[0] ?? 'ROLE_USER');
        $activity->setAction('Product Deleted');
        $activity->setTarget('product:' . $productId);
        $activity->setDescription($desc);

        $em->persist($activity);
        $em->flush();

        $this->addFlash('success', 'Product deleted.');
        return $this->redirectToRoute('admin_products');
    }
}
