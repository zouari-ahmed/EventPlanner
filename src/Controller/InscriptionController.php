<?php

namespace App\Controller;

use App\Repository\InscriptionRepository;
use App\Service\InscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/inscriptions')]
final class InscriptionController extends AbstractController
{
    // Annulation d'une inscription (POST + CSRF) : le statut passe à ANNULE, la place est libérée
    #[Route('/{id}/annuler', name: 'app_inscription_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(int $id, Request $request, InscriptionRepository $inscriptionRepository, InscriptionService $inscriptionService): Response
    {
        $inscription = $inscriptionRepository->find($id);
        if (!$inscription) {
            throw $this->createNotFoundException("L'inscription #$id n'existe pas.");
        }

        $evenementId = $inscription->getEvenement()->getId();

        if (!$this->isCsrfTokenValid('annuler' . $inscription->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
            return $this->redirectToRoute('app_evenement_show', ['id' => $evenementId]);
        }

        $inscriptionService->annulerInscription($inscription);

        $this->addFlash('warning', "L'inscription de {$inscription->getNomParticipant()} a été annulée. Une place est libérée.");
        return $this->redirectToRoute('app_evenement_show', ['id' => $evenementId]);
    }
}
