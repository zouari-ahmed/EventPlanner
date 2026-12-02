<?php

namespace App\Service;

use App\Entity\Evenement;
use App\Entity\Inscription;
use App\Repository\InscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;

class InscriptionService
{
    public function __construct(
        private EvenementService $evenementService,   // un service peut utiliser un autre service
        private InscriptionRepository $inscriptionRepository,
        private EntityManagerInterface $em,
        private NotificationService $notificationService,   // envoi des e-mails
    ) {
    }

    /**
     * L'événement accepte-t-il encore des participants ? (jauge non atteinte)
     */
    public function peutSinscrire(Evenement $evenement): bool
    {
        return !$this->evenementService->estComplet($evenement);
    }

    /**
     * Cette adresse e-mail a-t-elle déjà une inscription CONFIRMÉE pour cet événement ?
     */
    public function isEmailDejaInscrit(Evenement $evenement, string $email): bool
    {
        return $this->inscriptionRepository->count([
            'evenement' => $evenement,
            'emailParticipant' => mb_strtolower(trim($email)),
            'statut' => Inscription::STATUT_CONFIRME,
        ]) > 0;
    }

    /**
     * Les inscriptions sont fermées quand l'événement a déjà commencé.
     */
    public function estCommence(Evenement $evenement): bool
    {
        return $evenement->getDateDebut() <= new \DateTime();
    }

    /**
     * Exécute les validations, associe la date courante et persiste l'inscription.
     * Lance une exception avec un message clair si une règle n'est pas respectée.
     */
    public function enregistrerInscription(Inscription $inscription, Evenement $evenement): void
    {
        // Règle 0 : on ne s'inscrit pas à un événement déjà commencé
        if ($this->estCommence($evenement)) {
            throw new \LogicException("Les inscriptions sont fermées : l'événement a déjà commencé.");
        }

        // Règle 1 : contrôle de la jauge
        if (!$this->peutSinscrire($evenement)) {
            throw new \LogicException('Désolé, cet événement est complet.');
        }

        // On normalise l'e-mail : "Ali@Gmail.com " devient "ali@gmail.com"
        $email = mb_strtolower(trim($inscription->getEmailParticipant()));

        // Règle 2 : unicité de l'e-mail pour cet événement
        if ($this->isEmailDejaInscrit($evenement, $email)) {
            throw new \LogicException('Cette adresse e-mail est déjà inscrite à cet événement.');
        }

        $inscription->setEmailParticipant($email);
        $inscription->setEvenement($evenement);
        $inscription->setDateInscription(new \DateTimeImmutable());   // date courante
        $inscription->setStatut(Inscription::STATUT_CONFIRME);

        $this->em->persist($inscription);
        $this->em->flush();   // INSERT INTO inscription ...

        // E-mail de confirmation + fichier agenda (.ics) en pièce jointe
        $this->notificationService->envoyerConfirmation($inscription);
    }

    /**
     * Annulation : on garde la trace (statut ANNULE) au lieu de supprimer la ligne.
     */
    public function annulerInscription(Inscription $inscription): void
    {
        $inscription->setStatut(Inscription::STATUT_ANNULE);
        $this->em->flush();   // UPDATE inscription SET statut = 'ANNULE'

        $this->notificationService->envoyerAnnulation($inscription);
    }
}