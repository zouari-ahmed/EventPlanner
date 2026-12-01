<?php

namespace App\Form;

use App\Entity\Inscription;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class InscriptionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Seuls le nom et l'e-mail sont saisis : la date, le statut et l'événement
        // sont renseignés automatiquement par InscriptionService.
        $builder
            ->add('nomParticipant', TextType::class, [
                'label' => 'Nom complet',
                'attr' => ['placeholder' => 'Ex : Sarra Gharbi'],
            ])
            ->add('emailParticipant', EmailType::class, [
                'label' => 'Adresse e-mail',
                'attr' => ['placeholder' => 'Ex : sarra@etudiant.isaas.tn'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Inscription::class,
        ]);
    }
}
