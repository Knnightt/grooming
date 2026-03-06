<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/users')]
class UserController extends AbstractController
{
    private UserRepository $users;
    private SerializerInterface $serializer;

    public function __construct(UserRepository $users, SerializerInterface $serializer)
    {
        $this->users = $users;
        $this->serializer = $serializer;
    }

    #[Route('', name: 'api_users_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): JsonResponse
    {
        $users = $this->users->findAll();
        $data = $this->serializer->serialize(
            $users,
            'json',
            ['groups' => ['user:read']]
        );

        return new JsonResponse($data, JsonResponse::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(User $user): JsonResponse
    {
        $data = $this->serializer->serialize(
            $user,
            'json',
            ['groups' => ['user:read']]
        );

        return new JsonResponse($data, JsonResponse::HTTP_OK, [], true);
    }
}
