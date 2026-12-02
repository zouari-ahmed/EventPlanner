<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Repository\InscriptionRepository;
use App\Service\EvenementService;
use App\Service\InscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * ESPACE ÉTUDIANT : "Mon billet".
 * Le participant accède à son inscription grâce au lien secret reçu par e-mail (sans compte).
 */
#[Route('/mon-billet/{token}', requirements: ['token' => '[a-f0-9]{32}'])]
final class BilletController extends AbstractController
{
    #[Route('', name: 'app_billet', methods: ['GET'])]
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
    #[Route('/annuler', name: 'app_billet_annuler', methods: ['POST'])]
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
}
