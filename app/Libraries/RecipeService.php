<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Exceptions\HTTPException;
use RuntimeException;

final class RecipeService
{
    private const BASE_URL = 'https://api-resepmakanan-dinda-hsg6gqfeg4bafyha.eastasia-01.azurewebsites.net/api/resep';

    public function all(): array
    {
        return cache()->remember('racikrasa_catalog', 300, function () {
            return $this->summaries($this->request(''));
        });
    }

    public function findByProducts(array $products): array
    {
        $items = RecipeIngredients::fromProducts($products);
        if ($items === []) {
            return [];
        }

        $rows = $this->request('/rekomendasi-keranjang', ['items' => $items]);
        return $this->summaries($rows);
    }

    public function detail(int $id, array $products): array
    {
        // Tandai pilihan setelah membaca cache agar pilihan satu pengunjung tidak terbawa ke pengunjung lain.
        $recipe = cache()->remember('racikrasa_recipe_' . $id, 300, function () use ($id) {
            $row = $this->request('/' . $id);
            if (empty($row['judul']) || !is_array($row['bahan'] ?? null) || !is_array($row['langkah'] ?? null)
                || (int) ($row['id_resep'] ?? 0) !== $id) {
                throw new RuntimeException('Detail resep tidak valid.');
            }

            $ingredients = [];
            foreach ($row['bahan'] as $item) {
                if (empty($item['nama_bahan'])) {
                    continue;
                }
                $ingredient = [
                    'name'  => trim($item['nama_bahan']),
                    'qty'   => trim(($item['jumlah'] ?? '') . ' ' . ($item['satuan'] ?? '')),
                    'note'  => trim($item['keterangan'] ?? ''),
                    'group' => trim($item['kategori'] ?? ''),
                ];
                if (!in_array($ingredient, $ingredients, true)) {
                    $ingredients[] = $ingredient;
                }
            }

            $steps = $row['langkah'];
            // Nomor langkah bisa mulai dari 1 lagi pada setiap tahap.
            $order = count(array_unique(array_column($steps, 'nomor_langkah'))) < count($steps)
                ? 'id_langkah' : 'nomor_langkah';
            usort($steps, static fn ($a, $b) => (int) ($a[$order] ?? 0) <=> (int) ($b[$order] ?? 0));

            return [
                'id'          => $id,
                'name'        => $row['judul'],
                'ingredients' => $ingredients,
                'steps'       => array_values(array_filter(array_column($steps, 'deskripsi'))),
            ];
        });

        $selected = RecipeIngredients::fromProducts($products);
        $missing = [];
        foreach ($recipe['ingredients'] as $index => $item) {
            $name = RecipeIngredients::normalize($item['name']);
            $matched = false;
            foreach ($selected as $ingredient) {
                if (str_contains(' ' . $name . ' ', ' ' . $ingredient . ' ')) {
                    $matched = true;
                    break;
                }
            }
            $recipe['ingredients'][$index]['selected'] = $matched;
            if (!$matched) {
                $missing[] = $item['name'];
            }
        }
        $recipe['missing'] = array_values(array_unique($missing));
        $recipe['complete'] = $missing === [];
        return $recipe;
    }

    private function summaries(array $rows): array
    {
        $recipes = [];
        foreach ($rows as $row) {
            if (empty($row['id_resep']) || empty($row['judul'])) {
                throw new RuntimeException('Daftar resep tidak valid.');
            }
            $recipes[] = [
                'id'    => (int) $row['id_resep'],
                'name'  => trim($row['judul']),
                'likes' => (int) ($row['jumlah_suka'] ?? 0),
            ];
        }
        return $recipes;
    }

    private function request(string $path, ?array $body = null): array
    {
        $key = env('RECIPE_API_KEY');
        if (!$key) {
            throw new RuntimeException('Konfigurasi API resep belum tersedia.');
        }

        $options = [
            'headers' => ['X-API-KEY' => $key, 'Accept' => 'application/json'],
            'allow_redirects' => false,
            'http_errors' => false,
            'connect_timeout' => 4,
            'timeout' => 12,
        ];
        if ($body !== null) {
            $options['json'] = $body;
        }

        try {
            $response = service('curlrequest')->request($body === null ? 'GET' : 'POST', self::BASE_URL . $path, $options);
        } catch (HTTPException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke API resep.', 502, $e);
        }

        $status = $response->getStatusCode();
        if ($status === 404 && ctype_digit(ltrim($path, '/'))) {
            throw new RuntimeException('Resep tidak ditemukan.', 404);
        }

        $payload = json_decode($response->getBody(), true);
        if ($status !== 200 || !is_array($payload['data'] ?? null)) {
            throw new RuntimeException('Respons API resep tidak valid.', $status);
        }
        return $payload['data'];
    }
}
