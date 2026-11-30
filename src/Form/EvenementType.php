<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Evenement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class EvenementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => "Titre de l'événement",
            ])
            ->add('categorie', EntityType::class, [
                'class' => Categorie::class,      // liste déroulante remplie depuis la table categorie
                'choice_label' => 'nom',          // texte affiché pour chaque option
                'placeholder' => '-- Choisir une catégorie --',
                'label' => 'Catégorie',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 5],
            ])
            ->add('dateDebut', DateTimeType::class, [
                'label' => 'Date et heure de début',
                'widget' => 'single_text',        // un seul champ HTML5 (calendrier + heure)
            ])
            ->add('dateFin', DateTimeType::class, [
                'label' => 'Date et heure de fin',
                'widget' => 'single_text',
            ])
            ->add('lieu', TextType::class, [
                'label' => 'Lieu',
                'attr' => ['placeholder' => 'Ex : Amphi A, ISAAS Sfax'],
            ])
            ->add('capaciteMax', IntegerType::class, [
                'label' => 'Capacité maximale (places)',
                'attr' => ['min' => 1],
            ])
            ->add('imageFile', FileType::class, [
                'label' => "Affiche de l'événement (JPG, PNG, WEBP - 2 Mo max)",
                'mapped' => false,                // pas une propriété de l'entité : on gère le fichier dans le contrôleur
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        mimeTypesMessage: 'Veuillez envoyer une image valide (JPG, PNG ou WEBP).',
                    ),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Evenement::class,     // le formulaire remplit un objet Evenement
        ]);
    }
}