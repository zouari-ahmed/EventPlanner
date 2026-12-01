<?php

namespace App\Controller;

use App\Service\EvenementService;
use App\Service\StatistiqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    // Page d'accueil du site : les étudiants arrivent directement sur le catalogue
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function accueil(): Response
    {
        return $this->redirectToRoute('app_evenement_index');
    }

    // ADMINISTRATION - Tableau de bord (BONUS : statistiques et taux d'occupation par catégorie)
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(StatistiqueService $statistiqueService, EvenementService $evenementService): Response
    {
        $prochains = array_slice($evenementService->getEvenementsAVenir(), 0, 3);

        $stats = [];
        foreach ($prochains as $evenement) {
            $stats[$evenement->getId()] = [
                'complet' => $evenementService->estComplet($evenement),
                'restantes' => $evenementService->getPlacesRestantes($evenement),
            ];
        }

        return $this->render('home/index.html.twig', [
            'chiffres' => $statistiqueService->getChiffresCles(),
            'parCategorie' => $statistiqueService->getStatistiquesParCategorie(),
            'prochains' => $prochains,
            'stats' => $stats,
        ]);
    }
}
