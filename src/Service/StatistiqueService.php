<?php

namespace App\Service;

use App\Entity\Inscription;
use App\Repository\CategorieRepository;
use App\Repository\EvenementRepository;
use App\Repository\InscriptionRepository;

/**
 * BONUS - Dashboard statistique.
 * Réutilise EvenementService (un service peut dépendre d'un autre service).
 */
class StatistiqueService
{
    public function __construct(
        private EvenementService $evenementService,
        private EvenementRepository $evenementRepository,
        private CategorieRepository $categorieRepository,
        private InscriptionRepository $inscriptionRepository,
    ) {
    }

    /**
     * Les 4 chiffres clés affichés en haut du tableau de bord.
     */
    public function getChiffresCles(): array
    {
        return [
            'nbEvenements' => $this->evenementRepository->count([]),
            'nbAVenir' => count($this->evenementService->getEvenementsAVenir()),
            'nbInscriptions' => $this->inscriptionRepository->count(['statut' => Inscription::STATUT_CONFIRME]),
            'nbCategories' => $this->categorieRepository->count([]),
        ];
    }

    /**
     * Page d'accueil : chaque catégorie avec son nombre d'événements à venir.
     */
    public function getCategoriesAvecNombreAVenir(): array
    {
        $resultat = [];
        foreach ($this->categorieRepository->findBy([], ['nom' => 'ASC']) as $categorie) {
            $resultat[] = [
                'categorie' => $categorie,
                'nbAVenir' => count($this->evenementService->getEvenementsParCategorie($categorie)),
            ];
        }

        return $resultat;
    }

    /**
     * Pour chaque catégorie : nombre d'événements, inscrits, capacité
     * et TAUX D'OCCUPATION MOYEN (moyenne des taux de ses événements).
     */
    public function getStatistiquesParCategorie(): array
    {
        $resultat = [];

        foreach ($this->categorieRepository->findBy([], ['nom' => 'ASC']) as $categorie) {
            $evenements = $categorie->getEvenements();   // navigation OneToMany
            $sommeTaux = 0;
            $inscrits = 0;
            $capacite = 0;
            $complets = 0;

            foreach ($evenements as $evenement) {
                $sommeTaux += $this->evenementService->getTauxOccupation($evenement);
                $inscrits += $this->evenementService->getNombreInscriptions($evenement);
                $capacite += $evenement->getCapaciteMax();
                if ($this->evenementService->estComplet($evenement)) {
                    $complets++;
                }
            }

            $nb = count($evenements);
            $resultat[] = [
                'categorie' => $categorie,
                'nbEvenements' => $nb,
                'inscrits' => $inscrits,
                'capacite' => $capacite,
                'complets' => $complets,
                'tauxMoyen' => $nb > 0 ? round($sommeTaux / $nb, 1) : 0,
            ];
        }

        return $resultat;
    }
}
