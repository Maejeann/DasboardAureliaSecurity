<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class UserAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isEdit      = $options['is_edit'];
        $currentRole = $options['current_role'];

        $builder
            ->add('username', TextType::class, [
                'label' => 'Username',
                'constraints' => [
                    new Assert\NotBlank(['message' => 'Please enter a username.']),
                    new Assert\Length(['min' => 3, 'max' => 50]),
                ],
            ])
            ->add('role', ChoiceType::class, [
                'label'   => 'Role',
                'mapped'  => false,
                'choices' => [
                    'Admin' => 'ROLE_ADMIN',
                    'Staff' => 'ROLE_STAFF',
                    'User'  => 'ROLE_USER',
                ],
                'data' => $currentRole,
            ])
            ->add('plainPassword', PasswordType::class, [
                'label'    => $isEdit
                    ? 'New Password (leave blank to keep current)'
                    : 'Password',
                'mapped'   => false,
                'required' => !$isEdit,
                'attr'     => ['autocomplete' => 'new-password'],
                'constraints' => $isEdit ? [] : [
                    new Assert\NotBlank(['message' => 'Please enter a password.']),
                    new Assert\Length([
                        'min'        => 6,
                        'minMessage' => 'Password must be at least {{ limit }} characters.',
                        'max'        => 4096,
                    ]),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class'   => User::class,
            'is_edit'      => false,
            'current_role' => 'ROLE_USER',
        ]);
    }
}
