<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Form\EvenementType;
use App\Repository\CategorieRepository;
use App\Repository\EvenementRepository;
use App\Service\EvenementService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/evenements')]
final class EvenementController extends AbstractController
{
    // Le service métier est injecté une seule fois pour tout le contrôleur (Autowiring)
    public function __construct(
        private EvenementService $evenementService,
    ) {
    }

    // CATALOGUE : événements à venir en cartes + filtre par catégorie (?categorie=id)
    #[Route('', name: 'app_evenement_index', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categorieRepository): Response
    {
        $categorieId = $request->query->getInt('categorie');   // 0 si absent de l'URL
        $categorieSelectionnee = $categorieId ? $categorieRepository->find($categorieId) : null;

        if ($categorieSelectionnee) {
            $evenements = $this->evenementService->getEvenementsParCategorie($categorieSelectionnee);
        } else {
            $evenements = $this->evenementService->getEvenementsAVenir();
        }

        return $this->render('evenement/index.html.twig', [
            'evenements' => $evenements,
            'stats' => $this->calculerStats($evenements),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'categorieSelectionnee' => $categorieSelectionnee,
        ]);
    }

    // GESTION : tableau de TOUS les événements (passés et à venir) pour l'administration
    #[Route('/gestion', name: 'app_evenement_gestion', methods: ['GET'])]
    public function gestion(EvenementRepository $evenementRepository): Response
    {
        $evenements = $evenementRepository->findBy([], ['dateDebut' => 'DESC']);

        return $this->render('evenement/gestion.html.twig', [
            'evenements' => $evenements,
            'stats' => $this->calculerStats($evenements),
        ]);
    }

    // CREATE
    #[Route('/new', name: 'app_evenement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $evenement = new Evenement();   // createdAt est rempli par le constructeur
        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->gererUploadImage($form, $evenement, $slugger);

            $em->persist($evenement);
            $em->flush();

            $this->addFlash('success', "L'événement « {$evenement->getTitre()} » a été publié.");
            return $this->redirectToRoute('app_evenement_show', ['id' => $evenement->getId()]);
        }

        return $this->render('evenement/new.html.twig', [
            'form' => $form,
        ]);
    }

    // READ ONE : fiche détaillée
    #[Route('/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id, EvenementRepository $evenementRepository): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'nbInscrits' => $this->evenementService->getNombreInscriptions($evenement),
            'complet' => $this->evenementService->estComplet($evenement),
            'placesRestantes' => $this->evenementService->getPlacesRestantes($evenement),
        ]);
    }

    // UPDATE
    #[Route('/{id}/edit', name: 'app_evenement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, EvenementRepository $evenementRepository, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        $form = $this->createForm(EvenementType::class, $evenement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->gererUploadImage($form, $evenement, $slugger);
            $em->flush();   // entité déjà gérée -> UPDATE

            $this->addFlash('success', "L'événement a été modifié.");
            return $this->redirectToRoute('app_evenement_show', ['id' => $evenement->getId()]);
        }

        return $this->render('evenement/edit.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }

    // DELETE (POST + CSRF). Les inscriptions liées sont supprimées par ON DELETE CASCADE.
    #[Route('/{id}/delete', name: 'app_evenement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, EvenementRepository $evenementRepository, EntityManagerInterface $em): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        if (!$this->isCsrfTokenValid('delete' . $evenement->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_evenement_gestion');
        }

        $this->supprimerFichierImage($evenement->getImage());
        $em->remove($evenement);
        $em->flush();

        $this->addFlash('success', "L'événement a été supprimé.");
        return $this->redirectToRoute('app_evenement_gestion');
    }

    /**
     * Pour chaque événement : nombre d'inscrits, complet ou non, places restantes.
     * Résultat : [ id => ['inscrits' => 12, 'complet' => false, 'restantes' => 8], ... ]
     */
    private function calculerStats(array $evenements): array
    {
        $stats = [];
        foreach ($evenements as $evenement) {
            $stats[$evenement->getId()] = [
                'inscrits' => $this->evenementService->getNombreInscriptions($evenement),
                'complet' => $this->evenementService->estComplet($evenement),
                'restantes' => $this->evenementService->getPlacesRestantes($evenement),
            ];
        }

        return $stats;
    }

    /**
     * Upload sécurisé de l'affiche dans public/uploads/events/ (bonus).
     */
    private function gererUploadImage(FormInterface $form, Evenement $evenement, SluggerInterface $slugger): void
    {
        $fichier = $form->get('imageFile')->getData();
        if (!$fichier) {
            return;   // aucun fichier envoyé : on garde l'image actuelle
        }

        // Nom sûr et unique : "Affiche Conf!.png" -> "affiche-conf-6750f1a2b3c4d.png"
        $nomOriginal = pathinfo($fichier->getClientOriginalName(), PATHINFO_FILENAME);
        $nouveauNom = $slugger->slug($nomOriginal)->lower() . '-' . uniqid() . '.' . $fichier->guessExtension();

        $fichier->move($this->getParameter('kernel.project_dir') . '/public/uploads/events', $nouveauNom);

        $this->supprimerFichierImage($evenement->getImage());   // on remplace l'ancienne affiche
        $evenement->setImage($nouveauNom);                      // la BDD ne stocke que le nom du fichier
    }

    private function supprimerFichierImage(?string $nomFichier): void
    {
        if (!$nomFichier) {
            return;
        }
        $chemin = $this->getParameter('kernel.project_dir') . '/public/uploads/events/' . $nomFichier;
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}
