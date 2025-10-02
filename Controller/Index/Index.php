<?php
/**
 * Copyright © Joss All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Joss\NanoBanana\Controller\Index;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use GuzzleHttp\Client;
use Magento\Framework\Serialize\Serializer\Json;
use GuzzleHttp\Exception\ClientException;

class Index implements HttpGetActionInterface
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
     * Endpoint base de la API de Replicate.
     * Usamos el endpoint de 'predictions' para el flujo asíncrono.
     * Nota: Volvemos al endpoint genérico para mayor flexibilidad.
     */
    private const API_ENDPOINT = '';

    /**
     * IMPORTANTE: Reemplaza con tu clave de Replicate.
     * La autenticación se hace via Authorization: Bearer Header.
     */
    private const REPLICATE_API_KEY = '';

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
        // 2. ID del modelo de Stable Diffusion XL (SDXL) alojado en Replicate
        // NOTA: Se ha actualizado el hash de la versión a una más reciente para evitar el error "The specified version does not exist".
        $versionHash = '31e21b72e7c10b1126778846c241577a7966901e838b000cde9e1102e3b8b173';
        $modelId = "stability-ai/sdxl:{$versionHash}";

        // 3. Definir la instrucción (Prompt)
        $prompt = 'Un dragón épico, de escamas metálicas y ojos de rubí, volando sobre un volcán nevado bajo un cielo de atardecer dramático. Estilo: Pintura al óleo 4K, hiperrealista.';

        // 4. CONSTRUIR MANUALMENTE EL PAYLOAD (JSON BODY) REQUERIDO PARA Replicate
        $payload = [
//            'version' => $versionHash, // Versión del modelo
            'input' => [
                'prompt' => $prompt,
                "aspect_ratio" => "16:9",
                "output_format" => "jpg",
                "safety_filter_level" => "block_medium_and_above"
            ],
        ];

        try {
            // =========================================================
            // PASO 1: Iniciar la predicción (Llamada Asíncrona)
            // =========================================================
            $createResponse = $this->httpClient->post(self::API_ENDPOINT, [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . self::REPLICATE_API_KEY,
                ],
                'body' => $this->jsonSerializer->serialize($payload),
            ]);

            $prediction = $this->jsonSerializer->unserialize($createResponse->getBody()->getContents());
            $predictionUrl = $prediction['urls']['get'] ?? null;

            if (!$predictionUrl) {
                // Si falla, el error de Replicate suele estar en 'detail'
                $errorMessage = $prediction['detail'] ?? 'Error desconocido al iniciar la predicción. ¿Clave API correcta?';
                throw new \Exception("No se pudo iniciar la predicción: {$errorMessage}");
            }

            // =========================================================
            // PASO 2: Esperar y Obtener el Resultado (Simulación de Polling)
            // =========================================================
            $generatedImageUrl = null;
            $maxAttempts = 10;
            $delaySeconds = 3;

            for ($i = 0; $i < $maxAttempts; $i++) {
                // Hacemos una pausa para simular el tiempo de generación
                sleep($delaySeconds);

                $statusResponse = $this->httpClient->get($predictionUrl, [
                    'headers' => [
                        'Authorization' => 'Bearer ' . self::REPLICATE_API_KEY,
                    ],
                ]);
                $statusResult = $this->jsonSerializer->unserialize($statusResponse->getBody()->getContents());

                if (($statusResult['status'] ?? '') === 'succeeded') {
                    $generatedImageUrl = $statusResult['output'][0] ?? null;
                    break;
                }

                if (($statusResult['status'] ?? '') === 'failed') {
                    throw new \Exception('La generación falló en Replicate: ' . ($statusResult['error'] ?? 'Error desconocido.'));
                }
            }
            // 6. Extraer y mostrar la respuesta
            echo '<h1>Generación de Imagen: Stable Diffusion XL (Text-to-Image via Replicate)</h1>';
            echo "<h2>Motor Usado: {$modelId}</h2>";
            echo "<h2>Instrucción:</h2>";
            echo "<p>{$prompt}</p>";
            echo "<h2>Resultado Generado:</h2>";


            if ($generatedImageUrl) {
                    // --- INICIO DE LA CORRECCIÓN: DESCARGAR Y MOSTRAR COMO BASE64 ---

                    // 1. Descargar el contenido binario de la imagen de la URL generada.
                    $imageResponse = $this->httpClient->get($generatedImageUrl);
                    $imageContent = $imageResponse->getBody()->getContents();

                    // 2. Definir el MIME type (Asumimos 'image/jpeg' según el payload).
                    $mimeType = 'image/jpeg';

                    // 3. Convertir el contenido binario a Base64 para incrustar en el tag <img>.
                    $imageBase64 = base64_encode($imageContent);
                    $imageSrc = "data:{$mimeType};base64,{$imageBase64}";

                    // 4. Mostrar la imagen Base64 incrustada. Esto soluciona los problemas de CORS/CSP.
                    echo "<div style='padding: 15px; border: 1px solid #ccc; background-color: #f9f9f9;'>";
                    echo "<img src='{$imageSrc}' alt='Imagen Generada por Replicate' style='max-width: 100%; height: auto; border-radius: 8px;' />";
                    echo "</div>";

                    // Mantenemos el enlace a la URL original para que el usuario pueda guardarla.
                    echo "<p><strong>URL de la Imagen Generada (para guardar/verificar):</strong> <a href='{$generatedImageUrl}' target='_blank'>Ver Imagen</a></p>";

                    // --- FIN DE LA CORRECCIÓN ---
            } else {
                echo "<p style='color: orange;'>La imagen no terminó de generarse dentro del tiempo límite de la simulación.</p>";
                echo "<p>Estado final: " . ($statusResult['status'] ?? 'N/A') . "</p>";
            }

        } catch (ClientException $e) {
            // Manejo de errores 4xx y 5xx de Guzzle
            $response = $e->getResponse();
            $errorBody = $this->jsonSerializer->unserialize($response->getBody()->getContents());
            $errorMessage = $errorBody['detail'] ?? $e->getMessage();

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
