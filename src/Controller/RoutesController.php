<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class RoutesController extends AbstractController
{
    #[Route('/routes', methods:['get'])]
    public function index(): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => 'Method GET',
        ]);
    }

    #[Route('/routes/{id}', methods:['get'])]
    public function show(int $id): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => "Method GET | id={$id}",
        ]);
    }

    #[Route('/routes-querystring', methods:['get'])]
    public function querystring(Request $request): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => "Method GET querystring | id={$request->query->get('id')} | slug={$request->query->get('slug')}",
        ]);
    }

    #[Route('/routes', methods:['post'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        return $this->json([
            'status' => 'OK',
            'msg' => "Method Post | email={$data['email']}",
        ]);
    }

    #[Route('/routes/{id}', methods:['delete'])]
    public function delete(int $id): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => 'Method Delete | id={$id}',
        ]);
    }

    #[Route('/routes/{id}', methods:['put'])]
    public function update(int $id): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => 'Method PUT | id={$id}',
        ]);
    }

    #[Route('/routes-protect', methods:['get'])]
    public function protect(Request $request): JsonResponse
    {
        return $this->json([
            'status' => 'OK',
            'msg' => "Method GET | protected token={$request->headers->get('X-AUTH-Token')}",
        ]);
    }

    #[Route('/routes-upload', methods:['post'])]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if($file)
        {   $fileName = time().'.'.$file->guessExtension();
            try 
            {
                $file->move($this -> getParameter('recipies_directory'), $fileName);
            } catch (FileException $e) {
                return $this->json([
                    'status' => 'Error',
                    'msg' => "File unabled {$e}",
                ], Response::HTTP_BAD_REQUEST);
            }
        }else
        {
            return $this->json([
                'status' => 'Error',
                'msg' => "File unabled.",
            ], Response::HTTP_BAD_REQUEST);
        }
        return $this->json([
            'status' => 'OK',
            'msg' => "Method POST | Upload ",
        ], Response::HTTP_OK);
    }

     #[Route('/routes-download', methods:['post'])]
    public function download(Request $request): BinaryFileResponse
    {
        return $this->file('uploads/recepies/');
    }
}
