<?php
/**
 * Copyright © Joss All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Joss\NanoBanana\Controller\Banana;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Result\PageFactory;

class Test implements HttpGetActionInterface
{

    /**
     * @var PageFactory
     */
    protected $resultPageFactory;

    /**
     * @var Client
     */
    private $httpClient;

    /**
     * @var Json
     */
    private $jsonSerializer;

    /**
     * Endpoint base de la API de Gemini
     */
    private const API_ENDPOINT = '';
    private const API_KEY = '';

    /**
     * Constructor
     *
     * @param Client $httpClient Cliente Guzzle inyectado por Magento
     * @param Json $jsonSerializer Serializador JSON de Magento
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Client $httpClient,
        Json $jsonSerializer,
        PageFactory $resultPageFactory
    ) {
        $this->httpClient = $httpClient;
        $this->jsonSerializer = $jsonSerializer;
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Execute view action
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        // NOTA: Eliminamos la inyección y uso de Gemini\Factory y GeminiContentBuilder.

        // 2. Modelo de GENERACIÓN DE IMÁGENES (el modelo "Nano Banana")
        $model = 'gemini-2.5-flash-image-preview';

        // --- DATOS DE IMÁGENES (Base64 Placeholders) ---
        // Placeholder 1: Cuadrado negro simple
        $image1Base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        // Placeholder 2: Cuadrado rojo simple
        $image2Base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIwAAAABJRU5ErkJggg==';
        $mimeTypeString = 'image/png';

        // 3. Definir la instrucción
        $prompt = 'Combina el objeto de la primera imagen con el fondo de la segunda imagen, y crea un dragón épico volando sobre un volcán nevado. Estilo: Pintura al óleo dramática.';

        // 4. CONSTRUIR MANUALMENTE EL PAYLOAD (JSON BODY) REQUERIDO POR LA API
        // Esto sustituye la necesidad del GeminiContentBuilder.
        $payload = [
            'contents' => [
                [
                    'parts' => [
                        // Imagen 1
                        [
                            'inlineData' => [
                                'mimeType' => $mimeTypeString,
                                'data' => $image1Base64,
                            ],
                        ],
                        // Imagen 2
                        [
                            'inlineData' => [
                                'mimeType' => $mimeTypeString,
                                'data' => $image2Base64,
                            ],
                        ],
                        // Texto
                        [
                            'text' => $prompt,
                        ],
                    ],
                ],
            ],
        ];

        $apiUrl = self::API_ENDPOINT . "{$model}:generateContent?key=" . self::API_KEY;

        try {
            // 5. Realizar la solicitud HTTP usando Guzzle
            $response = $this->httpClient->post($apiUrl, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'body' => $this->jsonSerializer->serialize($payload),
            ]);

            // 6. Procesar la respuesta
            $responseBody = $response->getBody()->getContents();
            $result = $this->jsonSerializer->unserialize($responseBody);

            // 7. Extraer y mostrar la imagen (Parsing manual del JSON)
            $generatedImagePart = $result['candidates'][0]['content']['parts'][0]['inlineData'] ?? null;
            $generatedText = $result['candidates'][0]['content']['parts'][0]['text'] ?? '';

            echo '<h1>Generación de Imagen: Fusión de Dos Imágenes (Usando Guzzle)</h1>';
            echo "<h2>Modelo Usado: {$model}</h2>";
            echo "<h2>Instrucción:</h2>";
            echo "<p>{$prompt}</p>";
            echo "<h2>Resultado Generado:</h2>";

            if ($generatedImagePart) {
                $imageSrc = "data:{$generatedImagePart['mimeType']};base64,{$generatedImagePart['data']}";

                echo "<div style='padding: 15px; border: 1px solid #ccc; background-color: #f9f9f9;'>";
                echo "<img src='{$imageSrc}' alt='Imagen Generada por Gemini' style='max-width: 100%; height: auto; border-radius: 8px;' />";
                echo "</div>";
                echo "<p><strong>Tipo de Archivo Generado:</strong> {$generatedImagePart['mimeType']}</p>";
            } elseif (!empty($generatedText)) {
                // Muestra el texto de error si no hay imagen (por ejemplo, si la cuota falló)
                echo "<p>El modelo no devolvió una imagen en la respuesta.</p>";
                echo "<p>Mensaje de Respuesta: " . nl2br($generatedText) . "</p>";
            } else {
                echo "<p>El modelo no devolvió contenido visible.</p>";
            }


        } catch (ClientException $e) {
            // Manejo de errores 4xx y 5xx de Guzzle
            $response = $e->getResponse();
            $errorBody = $this->jsonSerializer->unserialize($response->getBody()->getContents());
            $errorMessage = $errorBody['error']['message'] ?? $e->getMessage();

            echo 'Ocurrió un error al contactar con la API (Guzzle Client Exception): ';
            echo "<p style='color: red;'>Código: " . $response->getStatusCode() . "</p>";
            echo "<p style='color: red; white-space: pre-wrap;'>" . nl2br($errorMessage) . "</p>";

        } catch (\Exception $e) {
            echo 'Ocurrió un error general: ' . $e->getMessage();
        }

        die();
        return $this->resultPageFactory->create();
    }
}
