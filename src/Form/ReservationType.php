<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Reservation;
use App\Entity\Site;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReservationType extends AbstractType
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
            ->add('edition', EntityType::class, [
                'class' => Edition::class,
                'choice_label' => fn (Edition $edition) =>
                    ($edition->getOeuvre()?->getTitre() ?? 'Edition').' (#'.$edition->getId().')',
                'placeholder' => 'Select an edition',
                'label' => 'Edition',
            ])
            ->add('siteRetrait', EntityType::class, [
                'class' => Site::class,
                'choice_label' => 'code',
                'placeholder' => 'Select a pickup branch',
                'label' => 'Pickup branch',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Reservation::class]);
    }
}
