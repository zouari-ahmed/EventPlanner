<?php

namespace App\Service;

use App\Entity\Inscription;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

/**
 * Envoi des e-mails aux participants (composant Symfony Mailer).
 * Les e-mails sont des templates Twig (templates/emails/).
 */
class NotificationService
{
    private const EXPEDITEUR = 'noreply@eventplanner.isaas.tn';

    public function __construct(
        private MailerInterface $mailer,
        private CalendrierService $calendrierService,
    ) {
    }

    /**
     * Confirmation d'inscription + fichier agenda (.ics) en pièce jointe.
     */
    public function envoyerConfirmation(Inscription $inscription): bool
    {
        $evenement = $inscription->getEvenement();

        $message = (new TemplatedEmail())
            ->from(new Address(self::EXPEDITEUR, 'EventPlanner ISAAS'))
            ->to(new Address($inscription->getEmailParticipant(), $inscription->getNomParticipant()))
            ->subject('Inscription confirmée : ' . $evenement->getTitre())
            ->htmlTemplate('emails/confirmation.html.twig')
            ->context(['inscription' => $inscription, 'evenement' => $evenement])
            ->attach(
                $this->calendrierService->genererIcs($evenement),
                'evenement-' . $evenement->getId() . '.ics',
                'text/calendar'
            );

        return $this->envoyer($message);
    }

    /**
     * Confirmation d'annulation.
     */
    public function envoyerAnnulation(Inscription $inscription): bool
    {
        $evenement = $inscription->getEvenement();

        $message = (new TemplatedEmail())
            ->from(new Address(self::EXPEDITEUR, 'EventPlanner ISAAS'))
            ->to(new Address($inscription->getEmailParticipant(), $inscription->getNomParticipant()))
            ->subject('Inscription annulée : ' . $evenement->getTitre())
            ->htmlTemplate('emails/annulation.html.twig')
            ->context(['inscription' => $inscription, 'evenement' => $evenement]);

        return $this->envoyer($message);
    }

    /**
     * "Retrouver mon billet" : un seul e-mail avec les liens de tous les billets de l'adresse.
     */
    public function envoyerMesBillets(string $email, array $inscriptions): bool
    {
        $message = (new TemplatedEmail())
            ->from(new Address(self::EXPEDITEUR, 'EventPlanner ISAAS'))
            ->to($email)
            ->subject('Vos billets EventPlanner')
            ->htmlTemplate('emails/mes_billets.html.twig')
            ->context(['inscriptions' => $inscriptions]);

        return $this->envoyer($message);
    }

    /**
     * Un problème d'envoi (serveur mail indisponible...) ne doit pas bloquer l'inscription.
     */
    private function envoyer(TemplatedEmail $message): bool
    {
        try {
            $this->mailer->send($message);
            return true;
        } catch (TransportExceptionInterface) {
            return false;
        }
    }
}
