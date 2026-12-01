<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    // Page de connexion de l'administrateur.
    // La vérification du mot de passe est faite automatiquement par le pare-feu (form_login).
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Déjà connecté : on va directement au tableau de bord
        if ($this->getUser()) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),   // garde l'identifiant saisi
            'error' => $authenticationUtils->getLastAuthenticationError(), // erreur éventuelle
        ]);
    }

    // Déconnexion : interceptée par le pare-feu (clé "logout" de security.yaml), ce code n'est jamais exécuté
    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode est interceptée par le pare-feu.');
    }
}
