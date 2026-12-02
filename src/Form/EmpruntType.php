<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\Emprunt;
use App\Entity\Exemplaire;
use App\Repository\ExemplaireRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class EmpruntType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => 'numeroCarte',
                'placeholder' => 'Select a member',
                'label' => 'Member',
            ])
            ->add('exemplaire', EntityType::class, [
                'class' => Exemplaire::class,
                'choice_label' => 'codeBarres',
                'query_builder' => fn (ExemplaireRepository $repo) => $repo
                    ->createQueryBuilder('e')
                    ->where('e.statut = :statut')
                    ->setParameter('statut', 'DISPONIBLE'),
                'placeholder' => 'Select an available copy',
                'label' => 'Copy',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Emprunt::class]);
    }
}
