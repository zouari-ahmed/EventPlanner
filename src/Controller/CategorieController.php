<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/categories')]   // ADMINISTRATION
final class CategorieController extends AbstractController
{
    // READ ALL : liste des catégories
    #[Route('', name: 'app_categorie_index', methods: ['GET'])]
    public function index(CategorieRepository $categorieRepository): Response
    {
        return $this->render('categorie/index.html.twig', [
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    // CREATE : ajout d'une catégorie
    #[Route('/new', name: 'app_categorie_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($categorie);   // NEW -> MANAGED (pas encore de SQL)
            $em->flush();               // INSERT INTO categorie ...

            $this->addFlash('success', 'La catégorie a été créée avec succès.');
            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/new.html.twig', [
            'form' => $form,
        ]);
    }

    // READ ONE : détail d'une catégorie
    #[Route('/{id}', name: 'app_categorie_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, CategorieRepository $categorieRepository): Response
    {
        $categorie = $categorieRepository->find($id);
        if (!$categorie) {
            throw $this->createNotFoundException("La catégorie #$id n'existe pas.");
        }

        return $this->render('categorie/show.html.twig', [
            'categorie' => $categorie,
        ]);
    }

    // UPDATE : modification d'une catégorie
    #[Route('/{id}/edit', name: 'app_categorie_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, CategorieRepository $categorieRepository, EntityManagerInterface $em): Response
    {
        $categorie = $categorieRepository->find($id);
        if (!$categorie) {
            throw $this->createNotFoundException("La catégorie #$id n'existe pas.");
        }

        $form = $this->createForm(CategorieType::class, $categorie);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();   // entité déjà MANAGED : pas besoin de persist() -> UPDATE

            $this->addFlash('success', 'La catégorie a été modifiée.');
            return $this->redirectToRoute('app_categorie_index');
        }

        return $this->render('categorie/edit.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
        ]);
    }

    // DELETE : suppression (POST uniquement + jeton CSRF)
    #[Route('/{id}/delete', name: 'app_categorie_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, CategorieRepository $categorieRepository, EntityManagerInterface $em): Response
    {
        $categorie = $categorieRepository->find($id);
        if (!$categorie) {
            throw $this->createNotFoundException("La catégorie #$id n'existe pas.");
        }

        if (!$this->isCsrfTokenValid('delete' . $categorie->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_categorie_index');
        }

        // Règle métier : on ne supprime pas une catégorie qui contient des événements
        if (count($categorie->getEvenements()) > 0) {
            $this->addFlash('danger', 'Impossible de supprimer : cette catégorie contient encore des événements.');
            return $this->redirectToRoute('app_categorie_index');
        }

        $em->remove($categorie);   // MANAGED -> REMOVED
        $em->flush();              // DELETE FROM categorie ...

        $this->addFlash('success', 'La catégorie a été supprimée.');
        return $this->redirectToRoute('app_categorie_index');
    }
}