<?php

namespace App\Controller;

use App\Entity\Evenement;
use App\Entity\Inscription;
use App\Form\EvenementType;
use App\Form\InscriptionType;
use App\Repository\CategorieRepository;
use App\Repository\EvenementRepository;
use App\Service\EvenementService;
use App\Service\InscriptionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

final class EvenementController extends AbstractController
{
    // Le service métier est injecté une seule fois pour tout le contrôleur (Autowiring)
    public function __construct(
        private EvenementService $evenementService,
    ) {
    }

    // ================= ESPACE ÉTUDIANT (public) =================

    // CATALOGUE : événements à venir en cartes + filtre par catégorie (?categorie=id)
    #[Route('/evenements', name: 'app_evenement_index', methods: ['GET'])]
    public function index(Request $request, CategorieRepository $categorieRepository): Response
    {
        $categorieId = $request->query->getInt('categorie');   // 0 si absent de l'URL
        $categorieSelectionnee = $categorieId ? $categorieRepository->find($categorieId) : null;
        $motCle = trim($request->query->getString('q'));      // BONUS : ?q=symfony

        if ($motCle !== '') {
            $evenements = $this->evenementService->rechercherEvenements($motCle, $categorieSelectionnee);
        } elseif ($categorieSelectionnee) {
            $evenements = $this->evenementService->getEvenementsParCategorie($categorieSelectionnee);
        } else {
            $evenements = $this->evenementService->getEvenementsAVenir();
        }

        return $this->render('evenement/index.html.twig', [
            'evenements' => $evenements,
            'stats' => $this->calculerStats($evenements),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'categorieSelectionnee' => $categorieSelectionnee,
            'motCle' => $motCle,
        ]);
    }

    // AGENDA : fichier .ics (format iCalendar) pour ajouter l'événement à Google Agenda, Outlook, téléphone...
    #[Route('/evenements/{id}/agenda.ics', name: 'app_evenement_agenda', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function agenda(int $id, EvenementRepository $evenementRepository): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        // Les dates sont converties en UTC (format iCalendar : 20261208T090000Z)
        $utc = new \DateTimeZone('UTC');
        $formater = fn (\DateTimeInterface $d) => \DateTimeImmutable::createFromInterface($d)->setTimezone($utc)->format('Ymd\THis\Z');

        // Échappement des caractères spéciaux du format iCalendar
        $texte = fn (?string $t) => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $t);

        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ISAAS//EventPlanner//FR',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:evenement-' . $evenement->getId() . '@eventplanner.isaas.tn',
            'DTSTAMP:' . $formater(new \DateTimeImmutable()),
            'DTSTART:' . $formater($evenement->getDateDebut()),
            'DTEND:' . $formater($evenement->getDateFin()),
            'SUMMARY:' . $texte($evenement->getTitre()),
            'DESCRIPTION:' . $texte($evenement->getDescription()),
            'LOCATION:' . $texte($evenement->getLieu()),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return new Response(implode("\r\n", $lignes) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="evenement-' . $evenement->getId() . '.ics"',
        ]);
    }

    // ================= ADMINISTRATION =================

    // GESTION : tableau de TOUS les événements (passés et à venir)
    #[Route('/admin/evenements', name: 'app_evenement_gestion', methods: ['GET'])]
    public function gestion(EvenementRepository $evenementRepository): Response
    {
        $evenements = $evenementRepository->findBy([], ['dateDebut' => 'DESC']);

        return $this->render('evenement/gestion.html.twig', [
            'evenements' => $evenements,
            'stats' => $this->calculerStats($evenements),
        ]);
    }

    // CREATE
    #[Route('/admin/evenements/new', name: 'app_evenement_new', methods: ['GET', 'POST'])]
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
            return $this->redirectToRoute('app_evenement_admin_show', ['id' => $evenement->getId()]);
        }

        return $this->render('evenement/new.html.twig', [
            'form' => $form,
        ]);
    }

    // FICHE ÉTUDIANT : détail + formulaire d'inscription (GET = affichage, POST = inscription)
    #[Route('/evenements/{id}', name: 'app_evenement_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(int $id, Request $request, EvenementRepository $evenementRepository, InscriptionService $inscriptionService): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        $inscription = new Inscription();
        $form = $this->createForm(InscriptionType::class, $inscription);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Toute la logique métier est dans le service (jauge, doublon, date, persistance)
                $inscriptionService->enregistrerInscription($inscription, $evenement);
                $this->addFlash('success', "Inscription confirmée pour {$inscription->getNomParticipant()} !");
            } catch (\LogicException $e) {
                $this->addFlash('danger', $e->getMessage());   // message clair venant du service
            }

            return $this->redirectToRoute('app_evenement_show', ['id' => $evenement->getId()]);
        }

        return $this->render('evenement/show.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
            'nbInscrits' => $this->evenementService->getNombreInscriptions($evenement),
            'complet' => $this->evenementService->estComplet($evenement),
            'placesRestantes' => $this->evenementService->getPlacesRestantes($evenement),
            'commence' => $inscriptionService->estCommence($evenement),
        ]);
    }

    // FICHE ADMIN : détail + liste des inscrits (consultation, annulation, export CSV)
    #[Route('/admin/evenements/{id}', name: 'app_evenement_admin_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function adminShow(int $id, EvenementRepository $evenementRepository): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        return $this->render('evenement/admin_show.html.twig', [
            'evenement' => $evenement,
            'nbInscrits' => $this->evenementService->getNombreInscriptions($evenement),
            'complet' => $this->evenementService->estComplet($evenement),
            'placesRestantes' => $this->evenementService->getPlacesRestantes($evenement),
            'taux' => $this->evenementService->getTauxOccupation($evenement),
        ]);
    }

    // UPDATE
    #[Route('/admin/evenements/{id}/edit', name: 'app_evenement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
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
            return $this->redirectToRoute('app_evenement_admin_show', ['id' => $evenement->getId()]);
        }

        return $this->render('evenement/edit.html.twig', [
            'evenement' => $evenement,
            'form' => $form,
        ]);
    }

    // DELETE (POST + CSRF). Les inscriptions liées sont supprimées par ON DELETE CASCADE.
    #[Route('/admin/evenements/{id}/delete', name: 'app_evenement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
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
