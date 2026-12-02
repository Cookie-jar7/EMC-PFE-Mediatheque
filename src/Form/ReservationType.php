<?php

namespace App\Form;

use App\Entity\Adherent;
use App\Entity\Edition;
use App\Entity\Exemplaire;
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
            ->add('dateReservation', null, [
                'widget' => 'single_text'
            ])
            ->add('dateMiseDeCote', null, [
                'widget' => 'single_text'
            ])
            ->add('dateExpirationRetrait', null, [
                'widget' => 'single_text'
            ])
            ->add('statut')
            ->add('adherent', EntityType::class, [
                'class' => Adherent::class,
                'choice_label' => 'id',
            ])
            ->add('edition', EntityType::class, [
                'class' => Edition::class,
                'choice_label' => 'id',
            ])
            ->add('siteRetrait', EntityType::class, [
                'class' => Site::class,
                'choice_label' => 'id',
            ])
            ->add('exemplaireAttribue', EntityType::class, [
                'class' => Exemplaire::class,
                'choice_label' => 'id',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
