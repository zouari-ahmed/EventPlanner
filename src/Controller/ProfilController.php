<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangementMotDePasseType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Profil de l'organisateur connecté (protégé deux fois : access_control ^/admin + #[IsGranted])
#[IsGranted('ROLE_ADMIN')]
final class ProfilController extends AbstractController
{
    #[Route('/admin/profil', name: 'app_profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, Security $security): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ChangementMotDePasseType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $nouveau = $form->get('nouveauMotDePasse')->getData();
            $user->setPassword($hasher->hashPassword($user, $nouveau));
            $em->flush(); // l'utilisateur est déjà géré par Doctrine : pas besoin de persist()

            // Le mot de passe a changé : on rafraîchit la session pour rester connecté
            // (sinon Symfony détecte le changement et déconnecte l'utilisateur).
            $security->login($user, 'form_login', 'main');

            $this->addFlash('success', 'Votre mot de passe a été modifié.');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('admin/profil.html.twig', [
            'form' => $form,
        ]);
    }
}
