<?php

namespace App\Controller;

use App\Entity\User;
use Firebase\JWT\JWT;
use App\Entity\Recipe;
use App\DTOS\RecipeDto;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
//Pagination
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;


final class RecipesController extends AbstractController
{
    private $em;
    private $slug;
    public function __construct(EntityManagerInterface $em, SluggerInterface $slug) {
        $this->em = $em;
        $this->slug = $slug;
    }

    #[Route('/recipes', methods:['get'])]
    public function index(Request $request, PaginatorInterface $pager): JsonResponse
    {
        $data = $this->em->getRepository(Recipe::class)->findBy(array(), array('id'=>'desc'));
        $page = $pager->paginate($data, $request->query->getInt('page', 1), 2);
        foreach($page as $d)
        {
            $da[] = [
                'id' => $d->getId(), 
                'name' => $d->getName(), 
                'slug'=> $d->getSlug(),
                'time'=> $d->getTime(),
                'description'=> $d->getDescription(),
                'date'=> $d->getDate()->format('d/m/Y'),
                'photo'=> $request->getUriForPath("/uploads/recepies/{$d->getPhoto()}"),
                'category_id'=> $d->getCategory()->getId(),
                'category_name'=> $d->getCategory()->getName(),
                'user_id' => $d->getUser() ? $d->getUser()->getId() : null,
                'user' => $d->getUser() ? $d->getUser()->getName() : null
            ];
        }
        return $this->json($da, Response::HTTP_OK);
    }

    #[Route('/recipes/{slug}', methods:['get'])]
    public function get(string $slug, Request $request,): JsonResponse
    {
        $data = $this->em->getRepository(Recipe::class)->findBy(array('slug' => $slug), array());

        if(!$data)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }
        
        return $this->json(
        [
            'id' => $data[0]->getId(), 
            'name' => $data[0]->getName(), 
            'slug'=> $data[0]->getSlug(),
            'time'=> $data[0]->getTime(),
            'description'=> $data[0]->getDescription(),
            'date'=> $data[0]->getDate()->format('d/m/Y'),
            'photo'=> $request->getUriForPath("/uploads/recepies/{$data[0]->getPhoto()}"),
            'category_id'=> $data[0]->getCategory()->getId(),
            'category_name'=> $data[0]->getCategory()->getName(),
            'user_id' => $d->getUser() ? $d->getUser()->getId() : null,
            'user' => $d->getUser() ? $d->getUser()->getName() : null
        ], Response::HTTP_OK);
    }

    #[Route('/api/recipes', methods:['post'])]
    public function store(Request $request, #[MapRequestPayload] RecipeDto $dto): JsonResponse
    {
        //Check Category exist.
        $category = $this->em->getRepository(Category::class)->find($dto->category_id);
        if(!$category)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'Category not Found',
            ], Response::HTTP_NOT_FOUND);
        }

        //Check id Slug exist.
        $slug = $this->em->getRepository(Recipe::class)->findBy(array('slug'=> $this->slug->slug(strtolower($dto->name))), array());
        if($slug)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'Slug already exist.',
            ], Response::HTTP_NOT_FOUND);
        }
        //Get Photo
        $photo = $request->files->get('photo');
        if($photo)
        {
            $newFile = time().'.'.$photo->guessExtension();
            try {
                $photo-> move($this->getParameter('recipies_directory'), $newFile);

                $decode = JWT::decode($request->headers->get('X-AUTH-TOKEN'), new Key($_ENV['JWT_SECRET'], 'HS512'));
                $user = $this->em->getRepository(User::class)->findOneBy(['id' => $decode->aud]);

                $entity = new Recipe();
                $entity->setName($dto->name);
                $entity->setTime($dto->time);
                $entity->setSlug($this->slug->slug(strtolower($dto->name)));
                $entity->setDescription($dto->description);
                $entity->setDate(new \DateTime());
                $entity->setCategory($category);
                $entity->setPhoto($newFile);
                $entity->setUser($user);
                $this->em->persist($entity);
                $this->em->flush();

                return $this->json([
                    'message' => 'Recipe Created.',
                    'Status' => 'MF',
                ], Response::HTTP_CREATED);
                
            } catch (FileException $e) {
                return $this->json([
                    'message' => 'Error '. $e,
                    'Status' => 'Category not Found',
                ], Response::HTTP_NOT_FOUND);
            }
        }else
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'Category not Found',
            ], Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/api/recipes/{id}', methods:['put'])]
    public function update(Request $request, #[MapRequestPayload] RecipeDto $dto, int $id): JsonResponse
    {
        $recipe = $this->em->getRepository(Recipe::class)->find($id);
        if(!$recipe)
        {
            return $this->json([
                'message' => 'Error recipe not Found',
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }

        $category = $this->em->getRepository(Category::class)->find($dto->category_id);
        if(!$category)
        {
            return $this->json([
                'message' => 'Error category not found',
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }

        $recipe->setName($dto->name);
        $recipe->setTime($dto->time);
        $recipe->setSlug($this->slug->slug(strtolower($dto->name)));
        $recipe->setDescription($dto->description);
        $recipe->setCategory($category);
        //$this->em->persist($entity);
        $this->em->flush();

        return $this->json([
            'message' => 'Recipe Updated.',
            'Status' => 'MF',
        ], Response::HTTP_OK);
    }

    #[Route('/api/recipes/{id}', methods:['delete'])]
    public function delete(Request $request, int $id): JsonResponse
    {
        $data = $this->em->getRepository(Recipe::class)->find($id);

         if(!$data)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => "Id Doesn't exist",
            ], Response::HTTP_NOT_FOUND);
        }

        unlink(getcwd().'/uploads/recepies/'.$data->getPhoto());

        $this->em->remove($data);
        $this->em->flush();

        return $this->json([
            'Status' => 'OK',
            'Message' => "Recipe Deleted",
        ], Response::HTTP_OK);

    }
}
