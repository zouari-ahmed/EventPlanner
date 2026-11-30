<?php

namespace App\Service;

use App\Entity\Categorie;
use App\Entity\Evenement;
use App\Entity\Inscription;
use App\Repository\EvenementRepository;
use App\Repository\InscriptionRepository;

class EvenementService
{
    // Injection des dépendances par le constructeur (Autowiring)
    public function __construct(
        private EvenementRepository $evenementRepository,
        private InscriptionRepository $inscriptionRepository,
    ) {
    }

    /**
     * Événements à venir : dateDebut >= maintenant (QueryBuilder).
     */
    public function getEvenementsAVenir(): array
    {
        return $this->evenementRepository->createQueryBuilder('e')
            ->andWhere('e.dateDebut >= :now')
            ->setParameter('now', new \DateTime())
            ->orderBy('e.dateDebut', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Événements à venir d'une catégorie ciblée (filtre du catalogue).
     */
    public function getEvenementsParCategorie(Categorie $categorie): array
    {
        return $this->evenementRepository->createQueryBuilder('e')
            ->andWhere('e.categorie = :categorie')
            ->andWhere('e.dateDebut >= :now')
            ->setParameter('categorie', $categorie)
            ->setParameter('now', new \DateTime())
            ->orderBy('e.dateDebut', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Nombre d'inscriptions CONFIRMÉES (les annulées ne comptent pas).
     */
    public function getNombreInscriptions(Evenement $evenement): int
    {
        return $this->inscriptionRepository->count([
            'evenement' => $evenement,
            'statut' => Inscription::STATUT_CONFIRME,
        ]);
    }

    /**
     * Complet si le nombre d'inscrits atteint la capacité maximale.
     */
    public function estComplet(Evenement $evenement): bool
    {
        return $this->getNombreInscriptions($evenement) >= $evenement->getCapaciteMax();
    }

    /**
     * Places restantes (utile pour l'affichage).
     */
    public function getPlacesRestantes(Evenement $evenement): int
    {
        return max(0, $evenement->getCapaciteMax() - $this->getNombreInscriptions($evenement));
    }
}