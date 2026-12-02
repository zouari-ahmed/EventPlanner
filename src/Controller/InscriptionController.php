<?php

namespace App\Controller;

use App\Entity\Inscription;
use App\Repository\EvenementRepository;
use App\Repository\InscriptionRepository;
use App\Service\InscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/inscriptions')]   // ADMINISTRATION
final class InscriptionController extends AbstractController
{
    // BONUS : export CSV de la liste des participants d'un événement (ouvrable dans Excel)
    #[Route('/evenement/{id}/export', name: 'app_inscription_export', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function export(int $id, EvenementRepository $evenementRepository): Response
    {
        $evenement = $evenementRepository->find($id);
        if (!$evenement) {
            throw $this->createNotFoundException("L'événement #$id n'existe pas.");
        }

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF");   // BOM UTF-8 : Excel affiche correctement les accents
        fputcsv($flux, ['Nom', 'E-mail', "Date d'inscription", 'Statut'], ';');

        foreach ($evenement->getInscriptions() as $inscription) {
            fputcsv($flux, [
                $inscription->getNomParticipant(),
                $inscription->getEmailParticipant(),
                $inscription->getDateInscription()->format('d/m/Y H:i'),
                $inscription->getStatut(),
            ], ';');
        }

        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);

        $nomFichier = 'inscrits-evenement-' . $evenement->getId() . '.csv';

        return new Response($contenu, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nomFichier . '"',
        ]);
    }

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
            return $this->redirectToRoute('app_evenement_admin_show', ['id' => $evenementId]);
        }

        // Déjà annulée : on ne refait rien (pas de deuxième e-mail au participant)
        if ($inscription->getStatut() === Inscription::STATUT_ANNULE) {
            $this->addFlash('warning', 'Cette inscription est déjà annulée.');
            return $this->redirectToRoute('app_evenement_admin_show', ['id' => $evenementId]);
        }

        $inscriptionService->annulerInscription($inscription);

        $this->addFlash('warning', "L'inscription de {$inscription->getNomParticipant()} a été annulée. Une place est libérée.");
        return $this->redirectToRoute('app_evenement_admin_show', ['id' => $evenementId]);
    }
}
