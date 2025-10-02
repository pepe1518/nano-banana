<?php
declare(strict_types=1);

namespace Joss\NanoBanana\Model\Gemini;

use Gemini\Data\Part;

/**
 * Clase Factory para crear instancias de Gemini\Data\Part.
 */
class PartFactory
{
    private BlobFactory $blobFactory;

    /**
     * @param BlobFactory $blobFactory
     */
    public function __construct(BlobFactory $blobFactory)
    {
        $this->blobFactory = $blobFactory;
    }

    /**
     * Crea una Part que contiene solo texto.
     *
     * @param string $text
     * @return Part
     */
    public function createTextPart(string $text): Part
    {
        // Esto devuelve un objeto Part
        return new Part(text: $text);
    }

    /**
     * Crea una Part que contiene datos de imagen en línea (Blob).
     *
     * @param string $mimeType
     * @param string $data Base64 encoded image data
     * @return Part
     */
    public function createBlobPart(string $mimeType, string $data): Part
    {
        // Esto devuelve un objeto Blob
        $blob = $this->blobFactory->create($mimeType, $data);

        // Esto devuelve un objeto Part, que es lo que espera la librería
        return new Part(inlineData: $blob);
    }
}
