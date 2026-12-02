<?php

namespace App\Controller;

use App\Service\EvenementService;
use App\Service\StatistiqueService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    // ACCUEIL PUBLIC (front-office) : présentation, chiffres, catégories, prochains événements
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function accueil(StatistiqueService $statistiqueService, EvenementService $evenementService): Response
    {
        $aVenir = $evenementService->getEvenementsAVenir();
        $prochains = array_slice($aVenir, 0, 3);
        $stats = $evenementService->getStatsPourListe($aVenir);

        return $this->render('home/index.html.twig', [
            'prochains' => $prochains,
            'stats' => $stats,
            'nbAVenir' => count($aVenir),
            'placesLibres' => array_sum(array_column($stats, 'restantes')),
            'categories' => $statistiqueService->getCategoriesAvecNombreAVenir(),
            'chiffres' => $statistiqueService->getChiffresCles(),
        ]);
    }

    // ADMINISTRATION - Tableau de bord (BONUS : statistiques et taux d'occupation par catégorie)
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(StatistiqueService $statistiqueService, EvenementService $evenementService): Response
    {
        $prochains = array_slice($evenementService->getEvenementsAVenir(), 0, 3);
        $stats = $evenementService->getStatsPourListe($prochains);

        return $this->render('admin/dashboard.html.twig', [
            'chiffres' => $statistiqueService->getChiffresCles(),
            'parCategorie' => $statistiqueService->getStatistiquesParCategorie(),
            'prochains' => $prochains,
            'stats' => $stats,
        ]);
    }
}
