<?php

namespace App\Form;

use App\Entity\Doctor;
use App\Entity\Specialty;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class DoctorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Prénom'])
            ->add('lastName', TextType::class, ['label' => 'Nom'])
            ->add('email', EmailType::class, ['label' => 'E-mail professionnel'])
            ->add('phone', TelType::class, ['label' => 'Téléphone professionnel'])
            ->add('specialty', EntityType::class, [
                'class' => Specialty::class,
                'choice_label' => 'name',
                'label' => 'Spécialité',
                'placeholder' => 'Choisir une spécialité',
            ])
            ->add('address', TextType::class, ['label' => 'Adresse du cabinet'])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 4],
            ])
            ->add('consultationStartTime', TimeType::class, [
                'label' => 'Début des consultations',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('consultationEndTime', TimeType::class, [
                'label' => 'Fin des consultations',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('slotDuration', IntegerType::class, [
                'label' => 'Durée d\'un créneau (minutes)',
            ])
            ->add('photo', FileType::class, [
                'label' => 'Photo (JPG, PNG ou WEBP, 2 Mo maximum)',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '2M',
                        mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                        maxSizeMessage: 'La photo est trop lourde (2 Mo maximum).',
                        mimeTypesMessage: 'Format refusé. Utilise une image JPG, PNG ou WEBP.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Doctor::class,
        ]);
    }
}