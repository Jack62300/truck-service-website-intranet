<?php

namespace App\Form;

use App\Entity\SharedFile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class SharedFileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('displayName', TextType::class, [
                'label' => 'Nom du fichier',
                'attr' => ['placeholder' => 'Ex: Procédure évacuation'],
            ])
            ->add('file', FileType::class, [
                'label' => 'Fichier',
                'mapped' => false,
                'required' => true,
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Veuillez sélectionner un fichier.']),
                    new Assert\File([
                        'maxSize' => '1G',
                        'mimeTypes' => [
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-powerpoint',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/vnd.oasis.opendocument.text',
                            'application/vnd.oasis.opendocument.spreadsheet',
                            'application/vnd.oasis.opendocument.presentation',
                            'application/rtf',
                            'text/plain',
                            'text/csv',
                            'text/xml',
                            'application/json',
                            'application/xml',
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                            'image/bmp',
                            'image/webp',
                            'image/svg+xml',
                            'image/tiff',
                            'video/mp4',
                            'video/x-msvideo',
                            'video/quicktime',
                            'video/x-matroska',
                            'video/x-ms-wmv',
                            'video/webm',
                            'audio/mpeg',
                            'audio/wav',
                            'audio/ogg',
                            'audio/flac',
                            'audio/aac',
                            'audio/x-wav',
                            'application/zip',
                            'application/x-rar-compressed',
                            'application/vnd.rar',
                            'application/x-7z-compressed',
                            'application/gzip',
                            'application/x-tar',
                        ],
                        'mimeTypesMessage' => 'Type de fichier non pris en charge. Formats acceptés : images, vidéos, audio, documents (PDF, Word, Excel, PowerPoint), archives (ZIP, RAR, 7z).',
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SharedFile::class,
        ]);
    }
}
