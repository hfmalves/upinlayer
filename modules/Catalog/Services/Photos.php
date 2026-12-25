<?php

namespace Modules\Catalog\Services;

use App\Models\Files\FilesModel;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Catalog\Models\PhotoModel;

/** Photos of the products of the current company. */
final class Photos
{
    public const ENTITY = 'catalog_photos';

    /** @param list<int> $products @return array<int, list<array>> By product, the main one first. */
    public static function of(array $products): array
    {
        $photos = [];
        foreach ($products === [] ? [] : model(PhotoModel::class, false)->whereIn('product_id', $products)->orderBy('position')->orderBy('id')->findAll() as $row) {
            $photos[(int) $row['product_id']][] = $row;
        }

        return $photos;
    }

    /** Address for shops and other systems. It opens while the product is not being prepared. */
    public static function url(array $photo): string
    {
        return service('domains')->url('photo/' . $photo['file_uuid'], (int) $photo['client_id']);
    }

    /** The image itself, or null when it is not there. */
    public static function send(array $photo, ResponseInterface $response, string $cache): ?ResponseInterface
    {
        $file = model(FilesModel::class, false)->where(['uuid' => $photo['file_uuid'], 'entity' => self::ENTITY])->first();
        $path = $file ? service('files')->path($file) : null;
        if ($path === null || !str_starts_with($file['mime_type'], 'image/')) {
            return null;
        }

        return $response
            ->setContentType($file['mime_type'], '')
            ->setHeader('Cache-Control', $cache)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }
}
