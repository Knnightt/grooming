<?php

namespace App\Controller\Api;

use App\Entity\Pet;
use App\Repository\PetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/pets')]
class PetController extends AbstractController
{
    private PetRepository $pets;
    private SerializerInterface $serializer;

    public function __construct(PetRepository $pets, SerializerInterface $serializer)
    {
        $this->pets = $pets;
        $this->serializer = $serializer;
    }

    #[Route('', name: 'api_pets_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(): JsonResponse
    {
        $pets = $this->pets->findAll();
        $data = $this->serializer->serialize(
            $pets,
            'json',
            ['groups' => ['pet:read']]
        );

        return new JsonResponse($data, JsonResponse::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'api_pets_show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Pet $pet): JsonResponse
    {
        $data = $this->serializer->serialize(
            $pet,
            'json',
            ['groups' => ['pet:read']]
        );

        return new JsonResponse($data, JsonResponse::HTTP_OK, [], true);
    }
}
