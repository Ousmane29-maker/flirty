<?php

namespace App\Form;

use App\Entity\UnregisteredUser;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Adresse Email',
                'constraints' => [
                    new NotBlank(['message' => 'L\'adresse email est obligatoire.']),
                    new Email(['message' => 'Veuillez saisir un email valide.']),
                ],
            ])
            ->add('pseudo', TextType::class, [
                'label' => 'Pseudo',
                'required' => true,
                'attr' => ['placeholder' => 'Choisissez votre pseudo'],
                'constraints' => [
                    new NotBlank(['message' => 'Le pseudo est obligatoire.']),
                    new Length([
                        'min' => 3,
                        'minMessage' => 'Le pseudo doit faire au moins {{ limit }} caractères.',
                        'max' => 20,
                        'maxMessage' => 'Le pseudo ne peut pas dépasser {{ limit }} caractères.',
                    ]),
                    new Regex([
                        'pattern' => '/^[a-zA-Z][a-zA-Z0-9_]+$/',
                        'message' => 'Le pseudo doit commencer par une lettre et ne peut contenir que des lettres, chiffres et underscores.'
                    ])
                ],
            ])
            ->add('agreeTerms', CheckboxType::class, [
                'label' => 'J\'accepte les conditions d\'utilisation',
                'mapped' => false,
                'constraints' => [
                    new IsTrue([
                        'message' => 'Vous devez accepter nos conditions pour continuer.',
                    ]),
                ],
            ])
            ->add('plainPassword', RepeatedType::class, [
                            'type' => PasswordType::class,
                            'mapped' => false,
                            'invalid_message' => 'Les deux mots de passe doivent être identiques.',
                            'options' => ['attr' => ['class' => 'password-field']],
                            'required' => true,
                            'first_options'  => [
                                'label' => 'Mot de passe',
                                'attr' => ['placeholder' => 'Votre mot de passe', 'class' => 'form-control']
                            ],
                            'second_options' => [
                                'label' => 'Confirmez le mot de passe',
                                'attr' => ['placeholder' => 'Confirmez votre mot de passe', 'class' => 'form-control']
                            ],
                            'constraints' => [
                                new NotBlank(['message' => 'Le mot de passe est obligatoire.']),
                                new Length([
                                    'min' => 8,
                                    'minMessage' => 'Votre mot de passe doit contenir au moins {{ limit }} caractères.',
                                    'max' => 4096,
                                ]),
                            ],
            ])
            ->add('identityDocuments', FileType::class, [
                'label' => 'Documents d\'identité (PDF, JPG, PNG)',
                'mapped' => false,
                'required' => true,
                'multiple' => true,
                'constraints' => [
                    new NotBlank(['message' => 'Veuillez uploader au moins un document.']),
                    new All([
                        'constraints' => [
                            new File([
                                'maxSize' => '5M',
                                'mimeTypes' => [
                                    'application/pdf',
                                    'image/jpeg',
                                    'image/png',
                                ],
                                'mimeTypesMessage' => 'Veuillez uploader un fichier PDF, JPG ou PNG valide.',
                                'maxSizeMessage' => 'Le fichier est trop lourd ({{ size }} {{ suffix }}). La limite est de {{ limit }} {{ suffix }}.',
                            ])
                        ]
                    ])
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => UnregisteredUser::class,
        ]);
    }
}
