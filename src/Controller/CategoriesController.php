<?php

namespace App\Controller;

use App\Entity\Recipe;
use App\Entity\Category;
use App\DTOS\CategoryDto;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class CategoriesController extends AbstractController
{
    private $em;
    private $slug;
    public function __construct(EntityManagerInterface $em, SluggerInterface $slug) {
        $this->em = $em;
        $this->slug = $slug;
    }

    #[Route('/categories', methods:['get'])]
    public function index(): JsonResponse
    {
        $data = $this->em->getRepository(Category::class)->findBy(array(), array('id'=>'desc'));
        foreach($data as $d)
        {
            $da[] = ['id' => $d->getId(), 'name' => $d->getName(), 'slug'=> $d->getSlug()];
        }
        return $this->json($da, Response::HTTP_OK);
    }

    #[Route('/categories/{id}', methods:['get'])]
    public function get(int $id): JsonResponse
    {
        $data = $this->em->getRepository(Category::class)->find($id);

        if(!$data)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json(['id' => $data->getId(), 'name' => $data->getName(), 'slug'=> $data->getSlug()], Response::HTTP_OK);
    }

    #[Route('/api/categories', methods:['post'])]
    public function store(Request $request, #[MapRequestPayload] CategoryDto $dto): JsonResponse
    {
        $entity = new Category();
        $entity->setName($dto->name);
        $entity->setSlug($this->slug->slug(strtolower($dto->name)));
        $this->em->persist($entity);
        $this->em->flush();

        return $this->json([
            'message' => 'Category Created.',
            'Status' => 'MF',
        ], Response::HTTP_CREATED);
    }

     #[Route('/api/categories/{id}', methods:['put'])]
    public function update(Request $request, #[MapRequestPayload] CategoryDto $dto, int $id): JsonResponse
    {
        $data = $this->em->getRepository(Category::class)->find($id);

         if(!$data)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => "Id Doesn't exist",
            ], Response::HTTP_NOT_FOUND);
        }

        $data->setName($dto->name);
        $data->setSlug($this->slug->slug(strtolower($dto->name)));
        $this->em->flush();
        return $this->json([
            'message' => 'OK',
            'Status' => "Category Updated.",
        ], Response::HTTP_OK);
    }

     #[Route('/api/categories/{id}', methods:['delete'])]
    public function delete(Request $request, int $id): JsonResponse
    {
        $data = $this->em->getRepository(Category::class)->find($id);

         if(!$data)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => "Id Doesn't exist",
            ], Response::HTTP_NOT_FOUND);
        }

        $exist = $this->em->getRepository(Recipe::class)->findBy(array('category'=> $id));
        if($exist)
        {
            return $this->json([
                'Status' => 'Error',
                'Message' => "Category is already in use by a Recipe.",
            ], Response::HTTP_BAD_REQUEST);
        }else
        {
            $this->em->remove($data);
            $this->em->flush();

            return $this->json([
                'Status' => 'OK',
                'Message' => "Category Deleted",
            ], Response::HTTP_OK);
        }
    }
}


