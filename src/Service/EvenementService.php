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
     * BONUS - Recherche multi-critères : mot-clé dans le titre, le lieu ou la description
     * (événements à venir), avec filtre de catégorie optionnel.
     */
    public function rechercherEvenements(string $motCle, ?Categorie $categorie = null): array
    {
        $qb = $this->evenementRepository->createQueryBuilder('e')
            ->andWhere('e.dateDebut >= :now')
            ->andWhere('e.titre LIKE :mot OR e.lieu LIKE :mot OR e.description LIKE :mot')
            ->setParameter('now', new \DateTime())
            ->setParameter('mot', '%' . $motCle . '%')
            ->orderBy('e.dateDebut', 'ASC');

        if ($categorie) {
            $qb->andWhere('e.categorie = :categorie')
               ->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Taux d'occupation d'un événement en % (inscrits confirmés / capacité).
     */
    public function getTauxOccupation(Evenement $evenement): float
    {
        if ($evenement->getCapaciteMax() <= 0) {
            return 0;
        }

        return round($this->getNombreInscriptions($evenement) * 100 / $evenement->getCapaciteMax(), 1);
    }

    /**
     * Pour une liste d'événements : inscrits, complet, places restantes.
     * Résultat : [ id => ['inscrits' => 12, 'complet' => false, 'restantes' => 8], ... ]
     */
    public function getStatsPourListe(array $evenements): array
    {
        $stats = [];
        foreach ($evenements as $evenement) {
            $stats[$evenement->getId()] = [
                'inscrits' => $this->getNombreInscriptions($evenement),
                'complet' => $this->estComplet($evenement),
                'restantes' => $this->getPlacesRestantes($evenement),
            ];
        }

        return $stats;
    }

    /**
     * Places restantes (utile pour l'affichage).
     */
    public function getPlacesRestantes(Evenement $evenement): int
    {
        return max(0, $evenement->getCapaciteMax() - $this->getNombreInscriptions($evenement));
    }
}