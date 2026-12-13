<?php

namespace App\Controllers;

use App\Libraries\RecipeIngredients;
use App\Libraries\RecipeService;
use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

class BikinMakan extends BaseController
{
    public function index(): string
    {
        $products = (new ProductModel())
            ->select('name')
            ->orderBy('name', 'ASC')
            ->findAll();

        $names = array_unique(array_column($products, 'name'));
        $usable = array_filter($names, static fn ($name) => RecipeIngredients::normalize($name) !== '');

        return view('recipes/index', ['names' => array_values($usable)]);
    }

    public function cari(): ResponseInterface
    {
        $names = $this->request->getGet('names');
        return $this->recipeResponse(static function (RecipeService $service) use ($names) {
            if ($names === null) {
                return $service->all();
            }
            return $service->findByProducts(is_array($names) ? array_slice($names, 0, 30) : []);
        });
    }

    public function detail(string $id): ResponseInterface
    {
        $names = $this->request->getGet('names');
        $products = is_array($names) ? array_slice($names, 0, 30) : [];
        return $this->recipeResponse(static fn (RecipeService $service) => $service->detail((int) $id, $products));
    }

    private function recipeResponse(callable $load): ResponseInterface
    {
        try {
            $data = $load(new RecipeService());
        } catch (RuntimeException $e) {
            $notFound = $e->getCode() === 404;
            $status = $notFound ? 404 : 502;
            if (!$notFound) {
                log_message('error', 'Permintaan API resep gagal (kode {code}).', ['code' => $e->getCode()]);
            }
            return $this->response->setStatusCode($status)->setJSON([
                'status' => $status,
                'message' => $notFound ? 'Resep tidak ditemukan.' : 'Layanan resep sedang tidak tersedia.',
            ]);
        }

        $result = ['status' => 200, 'data' => $data];
        if (array_is_list($data)) {
            $result['total'] = count($data);
        }
        return $this->response->setJSON($result);
    }
}
