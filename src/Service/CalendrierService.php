<?php

namespace App\Service;

use App\Entity\Evenement;

/**
 * Génère un fichier .ics (format standard iCalendar) pour un événement.
 * Utilisé par le bouton "Ajouter à mon agenda" ET joint à l'e-mail de confirmation.
 */
class CalendrierService
{
    public function genererIcs(Evenement $evenement): string
    {
        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ISAAS//EventPlanner//FR',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:evenement-' . $evenement->getId() . '@eventplanner.isaas.tn',
            'DTSTAMP:' . $this->dateUtc(new \DateTimeImmutable()),
            'DTSTART:' . $this->dateUtc($evenement->getDateDebut()),
            'DTEND:' . $this->dateUtc($evenement->getDateFin()),
            'SUMMARY:' . $this->texte($evenement->getTitre()),
            'DESCRIPTION:' . $this->texte($evenement->getDescription()),
            'LOCATION:' . $this->texte($evenement->getLieu()),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lignes) . "\r\n";
    }

    // Date convertie en UTC au format iCalendar, ex : 20261208T090000Z
    private function dateUtc(\DateTimeInterface $date): string
    {
        return \DateTimeImmutable::createFromInterface($date)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Ymd\THis\Z');
    }

    // Échappement des caractères spéciaux du format iCalendar
    private function texte(?string $texte): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], (string) $texte);
    }
}
