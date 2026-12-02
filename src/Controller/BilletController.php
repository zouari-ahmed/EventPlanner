<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Repository\InscriptionRepository;
use App\Service\EvenementService;
use App\Service\InscriptionService;
use App\Service\NotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * ESPACE ÉTUDIANT : "Mon billet".
 * Le participant accède à son inscription grâce au lien secret reçu par e-mail (sans compte).
 */
final class BilletController extends AbstractController
{
    #[Route('/mon-billet/{token}', name: 'app_billet', requirements: ['token' => '[a-f0-9]{32}'], methods: ['GET'])]
    public function show(string $token, InscriptionRepository $inscriptionRepository, InscriptionService $inscriptionService, EvenementService $evenementService): Response
    {
        $inscription = $inscriptionRepository->findOneBy(['token' => $token]);
        if (!$inscription) {
            throw $this->createNotFoundException('Billet introuvable.');
        }

        return $this->render('billet/show.html.twig', [
            'inscription' => $inscription,
            'evenement' => $inscription->getEvenement(),
            'commence' => $inscriptionService->estCommence($inscription->getEvenement()),
            'placesRestantes' => $evenementService->getPlacesRestantes($inscription->getEvenement()),
        ]);
    }

    // Le participant annule lui-même son inscription (POST + CSRF)
    #[Route('/mon-billet/{token}/annuler', name: 'app_billet_annuler', requirements: ['token' => '[a-f0-9]{32}'], methods: ['POST'])]
    public function annuler(string $token, Request $request, InscriptionRepository $inscriptionRepository, InscriptionService $inscriptionService): Response
    {
        $inscription = $inscriptionRepository->findOneBy(['token' => $token]);
        if (!$inscription) {
            throw $this->createNotFoundException('Billet introuvable.');
        }

        if (!$this->isCsrfTokenValid('annuler-billet' . $token, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
        } elseif ($inscriptionService->estCommence($inscription->getEvenement())) {
            $this->addFlash('danger', "L'événement a déjà commencé : l'annulation n'est plus possible.");
        } elseif ($inscription->getStatut() === Inscription::STATUT_ANNULE) {
            $this->addFlash('warning', 'Cette inscription est déjà annulée.');
        } else {
            $inscriptionService->annulerInscription($inscription);
            $this->addFlash('success', 'Votre inscription a bien été annulée. Un e-mail de confirmation vous a été envoyé.');
        }

        return $this->redirectToRoute('app_billet', ['token' => $token]);
    }

    /**
     * "Retrouver mon billet" : le participant saisit son e-mail et reçoit ses liens de billets PAR E-MAIL.
     * Sécurité : on affiche toujours le même message, pour ne pas révéler si une adresse est inscrite.
     */
    #[Route('/retrouver-mon-billet', name: 'app_billet_retrouver', methods: ['GET', 'POST'])]
    public function retrouver(Request $request, InscriptionRepository $inscriptionRepository, NotificationService $notificationService): Response
    {
        if ($request->isMethod('POST')) {
            $email = mb_strtolower(trim((string) $request->request->get('email')));

            if (!$this->isCsrfTokenValid('retrouver-billet', $request->request->get('_token'))) {
                $this->addFlash('danger', 'Jeton de sécurité invalide.');
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->addFlash('danger', "Cette adresse e-mail n'est pas valide.");
            } else {
                // Inscriptions confirmées de cette adresse qui possèdent un lien de billet
                $inscriptions = array_values(array_filter(
                    $inscriptionRepository->findBy(['emailParticipant' => $email, 'statut' => Inscription::STATUT_CONFIRME], ['dateInscription' => 'DESC']),
                    fn (Inscription $i) => $i->getToken() !== null
                ));

                if ($inscriptions) {
                    $notificationService->envoyerMesBillets($email, $inscriptions);
                }

                $this->addFlash('success', 'Si des inscriptions sont associées à cette adresse, vous allez recevoir un e-mail avec vos billets dans quelques instants.');
            }

            return $this->redirectToRoute('app_billet_retrouver');
        }

        return $this->render('billet/retrouver.html.twig');
    }
}
