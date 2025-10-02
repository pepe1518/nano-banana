<?php
declare(strict_types=1);

namespace Joss\NanoBanana\Model\Gemini;

use Gemini\Data\Blob;
use Gemini\Enums\MimeType;

/**
 * Clase Factory para crear instancias de Gemini\Data\Blob.
 */
class BlobFactory
{
    /**
     * Crea un objeto Blob a partir de datos codificados en Base64.
     *
     * @param string $mimeType String representation of the MimeType (e.g., 'image/png')
     * @param string $data Datos codificados en Base64
     * @return Blob
     */
    public function create(string $mimeType, string $data): Blob
    {
        // 1. Convertir la cadena $mimeType al objeto Enum requerido (MimeType::from())
        $mimeTypeEnum = MimeType::from($mimeType);

        // 2. Instanciar Blob con el Enum en lugar de la cadena.
        return new Blob(mimeType: $mimeTypeEnum, data: $data);
    }
}
