<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Crée un compte organisateur (ROLE_ADMIN) en base,
 * ou réinitialise son mot de passe si l'e-mail existe déjà.
 * Comme dans la vraie vie : pas d'inscription publique pour les administrateurs,
 * le compte est créé par le responsable technique.
 *
 * Utilisation : php bin/console app:creer-admin
 */
#[AsCommand(name: 'app:creer-admin', description: 'Crée un compte organisateur (ROLE_ADMIN) ou réinitialise son mot de passe')]
class CreerAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $hasher,
        private ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Compte organisateur');

        $email = mb_strtolower(trim((string) $io->ask('E-mail')));
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if ($user) {
            $io->note(sprintf('Le compte %s existe déjà : on va réinitialiser son mot de passe.', $email));
        } else {
            $user = new User();
            $user->setEmail($email)
                ->setNom((string) $io->ask('Nom complet'))
                ->setRoles(['ROLE_ADMIN']);
        }

        // Mot de passe demandé deux fois (il ne s'affiche pas à l'écran)
        $motDePasse = (string) $io->askHidden('Mot de passe (8 caractères minimum, ne s\'affiche pas)');
        $confirmation = (string) $io->askHidden('Confirmer le mot de passe');

        if ($motDePasse !== $confirmation) {
            $io->error('Les deux mots de passe ne correspondent pas.');

            return Command::FAILURE;
        }
        if (mb_strlen($motDePasse) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');

            return Command::FAILURE;
        }

        // Le mot de passe est haché (bcrypt/argon) avant d'être enregistré
        $user->setPassword($this->hasher->hashPassword($user, $motDePasse));

        // Mêmes règles que dans les formulaires : #[Assert\Email], #[UniqueEntity]...
        $erreurs = $this->validator->validate($user);
        if (count($erreurs) > 0) {
            foreach ($erreurs as $erreur) {
                $io->error($erreur->getPropertyPath().' : '.$erreur->getMessage());
            }

            return Command::FAILURE;
        }

        if (null === $user->getId()) {
            $this->em->persist($user); // nouveau compte
        }
        $this->em->flush();

        $io->success(sprintf(
            'Compte %s prêt (%d caractères enregistrés pour le mot de passe).',
            $user->getEmail(),
            mb_strlen($motDePasse)
        ));

        return Command::SUCCESS;
    }
}
