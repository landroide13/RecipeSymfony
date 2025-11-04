<?php

namespace App\Controller;

use App\Entity\User;
use Firebase\JWT\Key;
use App\Entity\Recipe;
use Firebase\JWT\JWT; 
use App\Entity\Category;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

final class RecipesHelperController extends AbstractController
{
    private $em;
    public function __construct(EntityManagerInterface $em) {
        $this->em = $em;
    }

     #[Route('/api/recipes-panel', methods:['get'])]
    public function get(Request $request): JsonResponse
    {
        $decode = JWT::decode($apiToken, new Key($_ENV['JWT_SECRET'], 'HS512'));
        $user = $this->em->getRepository(User::class)->findOneBy(['id' => $decode->aud]);
        $data = $this->em->getRepository(Recipe::class)->findBy(array('user'=> $user), array('id'=>'desc'));
        
        foreach($data as $d)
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

    #[Route('/recipes-home', methods:['get'])]
    public function index(Request $request): JsonResponse
    {
        $data = $this->em->getRepository(Recipe::class)->findBy(array(), array('id'=>'asc'), 3);
        foreach($data as $d)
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

    #[Route('/recipes-search', methods:['get'])]
    public function search(Request $request): JsonResponse
    {
        $category = $this->em->getRepository(Category::class)->find($request->query->get('category_id'));
        if(!$category)
        {
            return $this->json([
                'message' => 'Error',
                'Status' => "Id Doesn't exist",
            ], Response::HTTP_NOT_FOUND);
        }

        $res = $this->em->getRepository(Recipe::class)
                ->createQueryBuilder('r')
                ->andWhere('r.name LIKE :search')
                ->setParameter('search', '%'.$request->query->get('search').'%')
                ->andWhere('r.category = '. $request->query->get('category_id'))
                ->getQuery()
                ->getResult();
        if(sizeof($res) == 0)
        {
            $data = [];
        }
        else
        {
            foreach($res as $d)
            {
                $data[] = [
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
        }
        return $this->json($data, Response::HTTP_OK);        
    }

    #[Route('/api/recipes-photo', methods:['post'])]
    public function photo(Request $request): JsonResponse
    {
        $recipe = $this->em->getRepository(Recipe::class)->find($request->request->get('id'));
        if(!$recipe)
        {
            return $this->json([
                'message' => 'Error recipe not Found',
                'Status' => 'URL Unable',
            ], Response::HTTP_NOT_FOUND);
        }

        $photo = $request->files->get('photo');
        if($photo)
        {
            $newFile = time().'.'.$photo->guessExtension();
            try {
                $photo->move($this->getParameter('recipies_directory'), $newFile);
                unlink(getcwd().'/uploads/recepies/'.$recipe->getPhoto());
                $recipe->setPhoto($newFile);
                $this->em->flush();

                return $this->json([
                    'message' => 'Photo Updated.',
                    'Status' => 'MF',
                ], Response::HTTP_OK);

            } catch (FileException $e) {
                return $this->json([
                    'message' => 'Error '. $e,
                    'Status' => 'Problem not Found',
                ], Response::HTTP_NOT_FOUND);
            }
            
        } else
        {
            return $this->json([
                'message' => 'Error',
                'Status' => 'URL not Found',
            ], Response::HTTP_NOT_FOUND);
        }   
    }
}
