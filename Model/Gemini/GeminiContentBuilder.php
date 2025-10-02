<?php
declare(strict_types=1);

namespace Joss\NanoBanana\Model\Gemini;

use Gemini\Data\Part;
use Gemini\Data\Blob;
use Gemini\Enums\MimeType;

/**
 * Helper class to encapsulate the creation of Gemini DTOs (Part and Blob).
 * This ensures the Controller uses proper DI without issues from Magento's DI
 * system trying to instantiate external DTOs/Enums.
 */
class GeminiContentBuilder
{
    /**
     * Creates a Part object containing only text.
     *
     * @param string $prompt
     * @return Part
     */
    public function createTextPart(string $prompt): Part
    {
        // Usamos 'new' aquí para construir el DTO sin la intervención problemática del Object Manager.
        return new Part(text: $prompt);
    }

    /**
     * Creates a Part object containing an image (Base64 data).
     *
     * @param string $base64Data
     * @param string $mimeTypeString
     * @return Part
     */
    public function createImagePart(string $base64Data, string $mimeTypeString = 'image/png'): Part
    {
        // 1. Convertir la cadena MIME Type al objeto Enum requerido (MimeType::from())
        $mimeTypeEnum = MimeType::from($mimeTypeString);

        // 2. Crear el Blob object (datos en línea)
        $blob = new Blob(
            mimeType: $mimeTypeEnum,
            data: $base64Data
        );

        // 3. Crear el Part object conteniendo el Blob
        return new Part(inlineData: $blob);
    }
}
