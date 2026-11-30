<?php

namespace App\Form;

use App\Entity\MedicalRecord;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\NotNull;

class MedicalRecordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre du document'])
            ->add('description', TextareaType::class, [
                'label' => 'Description (facultatif)',
                'required' => false,
                'attr' => ['rows' => 3],
            ])
            ->add('file', FileType::class, [
                'label' => 'Fichier PDF (5 Mo maximum)',
                'mapped' => false,
                'constraints' => [
                    new NotNull(message: 'Choisis un fichier PDF.'),
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['application/pdf'],
                        maxSizeMessage: 'Le fichier est trop lourd (5 Mo maximum).',
                        mimeTypesMessage: 'Seuls les fichiers PDF sont acceptés.',
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MedicalRecord::class]);
    }
}