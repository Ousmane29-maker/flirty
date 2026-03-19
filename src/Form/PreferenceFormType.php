<?php

namespace App\Form;

use App\Entity\Preference;
use App\Enum\Gender;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\RangeType;

use Symfony\Component\Validator\Constraints\Range;

class PreferenceFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('mailNotification', CheckboxType::class, [
                'label' => 'Notification par mail',
                'required' => false,
            ])

            ->add('ageMin', IntegerType::class, [
                'required' => false,
                'label' => 'Âge minimum',
                'attr' => [
                    'min' => 18,
                    'max' => 100,
                ],
                'constraints' => [
                    new Range(
                        min: 18,
                        max: 100,
                        notInRangeMessage: 'L\'âge doit être entre {{ min }} et {{ max }} ans.',
                    )
                ],
            ])

            ->add('ageMax', IntegerType::class, [
                'required' => false,
                'label' => 'Âge maximum',
                'attr' => [
                    'min' => 18,
                    'max' => 100,
                ],
                'constraints' => [
                    new Range(
                        min: 18,
                        max: 100,
                        notInRangeMessage: 'L\'âge doit être entre {{ min }} et {{ max }} ans.',
                    )
                ],
            ])

            ->add('genderType', ChoiceType::class, [
                'label' => 'Genre recherché',
                'required' => false,
                'choices' => [
                    'Homme' => Gender::MALE,
                    'Femme' => Gender::FEMALE,
                    'Autres' => Gender::AUTRES,
                ],
                'placeholder' => 'Sélectionner',
            ])

            ->add('distanceMax', RangeType::class, [
                'label' => 'Distance maximale (km)',
                'attr' => [
                    'min' => 10,
                    'max' => 10000,
                    'class' => 'slider',
                ],
            ])
        ;

        $builder->addEventListener(
            \Symfony\Component\Form\FormEvents::POST_SUBMIT,
            function (\Symfony\Component\Form\FormEvent $event) {
                $form = $event->getForm();
                $data = $event->getData(); // instance de Preference

                if ($data->getAgeMin() !== null && $data->getAgeMax() !== null) {
                    if ($data->getAgeMin() > $data->getAgeMax()) {
                        $form->get('ageMin')->addError(
                            new \Symfony\Component\Form\FormError('L\'âge minimum doit être inférieur ou égal à l\'âge maximum.')
                        );
                        $form->get('ageMax')->addError(
                            new \Symfony\Component\Form\FormError('L\'âge maximum doit être supérieur ou égal à l\'âge minimum.')
                        );
                    }
                }
            }
        );
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Preference::class,
        ]);
    }
}
