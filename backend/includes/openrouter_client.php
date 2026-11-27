<?php

require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';

class OpenRouterClient
{
    private string $apiKey;
    private string $model;
    private string $chatModel;
    private array $fallbackModels;
    private int $imageMaxTokens;
    private int $chatMaxTokens;

    public function __construct()
    {
        $this->apiKey = $this->normalizeApiKey(Env::get('OPENROUTER_API_KEY', ''));
        $this->model = $this->setting('openrouter_model', Env::get('OPENROUTER_MODEL', 'google/gemini-3.1-flash-image'));
        $this->chatModel = $this->setting('openrouter_chat_model', Env::get('OPENROUTER_CHAT_MODEL', 'google/gemini-2.5-flash-lite'));
        $fallbacks = Env::get('OPENROUTER_FALLBACK_MODELS', 'google/gemini-3.1-flash-image,google/gemini-3-pro-image');
        $this->fallbackModels = array_values(array_filter(array_map('trim', explode(',', $fallbacks))));
        $this->imageMaxTokens = min(3000, max(512, (int) Env::get('OPENROUTER_IMAGE_MAX_TOKENS', '3000')));
        $this->chatMaxTokens = max(128, (int) Env::get('OPENROUTER_CHAT_MAX_TOKENS', '500'));
    }

    private function normalizeApiKey(?string $apiKey): string
    {
        $apiKey = trim((string) $apiKey);
        if (stripos($apiKey, 'Bearer ') === 0) {
            $apiKey = trim(substr($apiKey, 7));
        }

        $placeholders = [
            'your_openrouter_api_key',
            'your-openrouter-api-key',
            'replace_me',
            'changeme',
        ];

        return in_array(strtolower($apiKey), $placeholders, true) ? '' : $apiKey;
    }

    private function setting(string $key, string $default): string
    {
        try {
            $pdo = (new Database())->getConnection();
            if (!$pdo) {
                return $default;
            }
            $stmt = $pdo->prepare('SELECT setting_value FROM site_settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $value = trim((string) $stmt->fetchColumn());
            return $value !== '' ? $value : $default;
        } catch (Exception $e) {
            return $default;
        }
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function generateHairstylePreview(
        string $userImagePath,
        string $styleImageUrl,
        string $prompt,
        string $gender,
        string $faceShape,
        string $hairLength,
        string $styleName
    ): array {
        if (!$this->isConfigured()) {
            throw new RuntimeException('AI service is not configured. Add OPENROUTER_API_KEY to .env');
        }

        $userDataUrl = $this->pathToDataUrl($userImagePath);
        $styleDataUrl = $this->urlToDataUrl($styleImageUrl);

        $systemPrompt = 'You are a professional salon AI visualization expert for Elegance Salon. '
            . 'Generate a photorealistic portrait showing how the person would look after receiving the salon service. '
            . 'CRITICAL: Preserve exact face identity, facial features, skin tone, and facial structure. '
            . 'Only modify hair and grooming as specified. Output salon-quality realistic results.';

        $userText = "Apply this salon style preview.\n"
            . "Style: {$styleName}\n"
            . "Gender: {$gender}\n"
            . "Face shape: {$faceShape}\n"
            . "Hair length: {$hairLength}\n"
            . "Instructions: {$prompt}\n"
            . "Image 1 is the customer's face photo. Image 2 is the reference gallery style. "
            . "Generate how the customer would look with this hairstyle/beauty treatment while keeping their face recognizable.";

        $content = [
            ['type' => 'text', 'text' => $userText],
            ['type' => 'image_url', 'image_url' => ['url' => $userDataUrl]],
        ];

        if ($styleDataUrl) {
            $content[] = ['type' => 'image_url', 'image_url' => ['url' => $styleDataUrl]];
        }

        $payload = [
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $content],
            ],
            'modalities' => ['image', 'text'],
            'max_tokens' => $this->imageMaxTokens,
        ];

        $response = $this->requestWithFallback($payload);
        $imageData = $this->extractImageFromResponse($response);

        if (!$imageData) {
            throw new RuntimeException('AI did not return an image. Try a clearer front-facing photo.');
        }

        return [
            'image_data' => $imageData,
            'raw' => $response,
        ];
    }

    public function generateChatReply(string $message, string $theme = 'female'): string
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('AI service is not configured. Add OPENROUTER_API_KEY to .env');
        }

        $isMale = $theme === 'male';
        $salonName = $isMale ? 'Elegance Barber' : 'Elegance Salon';
        $serviceContext = $isMale
            ? 'Men services: Hair Cut Rs. 500, Beard Trim Rs. 300, Hot Towel Shave Rs. 700, Facial Rs. 1500, Hair Color Rs. 2500. Hours: Monday-Saturday 10 AM-10 PM, Sunday 12 PM-8 PM. Address: ABC Salon, Gulshan-e-Iqbal, Karachi.'
            : 'Women services: Hair Cut Rs. 1000, Hair Spa Rs. 2500, Party Makeup Rs. 5000, Bridal Makeup Rs. 25000, Manicure Rs. 2000, Pedicure Rs. 2500. Hours: Monday-Saturday 10 AM-10 PM, Sunday 12 PM-8 PM. Address: ABC Salon, Gulshan-e-Iqbal, Karachi.';

        $payload = [
            'model' => $this->chatModel,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => "You are {$salonName}'s helpful website chatbot. Answer briefly, warmly, and only about salon services, pricing, bookings, memberships, timings, address, gallery, and AI try-on. If asked to book, guide the user to the Book page. {$serviceContext}",
                ],
                ['role' => 'user', 'content' => $message],
            ],
            'max_tokens' => $this->chatMaxTokens,
            'temperature' => 0.4,
        ];

        $response = $this->request($payload);
        $reply = trim((string) ($response['choices'][0]['message']['content'] ?? ''));
        if ($reply === '') {
            throw new RuntimeException('AI chatbot returned an empty response.');
        }

        return $reply;
    }

    private function requestWithFallback(array $payload): array
    {
        $models = array_values(array_unique(array_merge([$this->model], $this->fallbackModels)));
        $lastError = null;

        foreach ($models as $model) {
            try {
                $payload['model'] = $model;
                return $this->request($payload);
            } catch (RuntimeException $e) {
                $lastError = $e;
                if (!$this->shouldTryNextModel($e->getMessage())) {
                    throw $e;
                }
                error_log("OpenRouter model unavailable ({$model}): " . $e->getMessage());
            }
        }

        throw $lastError ?? new RuntimeException('AI API error: no available image model.');
    }

    private function shouldTryNextModel(string $message): bool
    {
        $message = strtolower($message);
        return str_contains($message, 'no endpoints found')
            || str_contains($message, 'model not found')
            || str_contains($message, 'not a valid model');
    }

    private function request(array $payload): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('AI service is not configured. Add a valid OPENROUTER_API_KEY to .env');
        }

        $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
                'HTTP-Referer: http://localhost/elegance-salon',
                'X-Title: Elegance Salon AI',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
        ]);

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('AI request failed: ' . $error);
        }

        $decoded = json_decode($body, true);
        if ($status >= 400) {
            $msg = $decoded['error']['message'] ?? $decoded['error'] ?? $body;
            if ($status === 401 && str_contains(strtolower((string) $msg), 'missing authentication')) {
                throw new RuntimeException('AI service is not authenticated. Replace OPENROUTER_API_KEY in .env with a valid OpenRouter API key.');
            }
            throw new RuntimeException('AI API error: ' . $msg);
        }

        return $decoded ?? [];
    }

    private function extractImageFromResponse(array $response): ?string
    {
        $message = $response['choices'][0]['message'] ?? [];

        if (!empty($message['images'])) {
            foreach ($message['images'] as $img) {
                $url = $img['image_url']['url'] ?? $img['url'] ?? '';
                if (str_starts_with($url, 'data:image')) {
                    return $this->dataUrlToBinary($url);
                }
            }
        }

        $content = $message['content'] ?? '';
        if (is_array($content)) {
            foreach ($content as $part) {
                if (($part['type'] ?? '') === 'image_url') {
                    $url = $part['image_url']['url'] ?? '';
                    if (str_starts_with($url, 'data:image')) {
                        return $this->dataUrlToBinary($url);
                    }
                }
            }
        }

        if (is_string($content) && preg_match('/data:image\/[^;]+;base64,([A-Za-z0-9+\/=]+)/', $content, $m)) {
            return base64_decode($m[1]);
        }

        return null;
    }

    private function pathToDataUrl(string $path): string
    {
        if (!is_file($path)) {
            throw new RuntimeException('Uploaded photo not found.');
        }
        $mime = mime_content_type($path) ?: 'image/jpeg';
        $data = base64_encode(file_get_contents($path));
        return "data:{$mime};base64,{$data}";
    }

    private function urlToDataUrl(string $url): ?string
    {
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, 'data:image')) {
            return $url;
        }
        if (str_starts_with($url, '/')) {
            $local = $_SERVER['DOCUMENT_ROOT'] . $url;
            if (is_file($local)) {
                return $this->pathToDataUrl($local);
            }
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $data = curl_exec($ch);
        curl_close($ch);
        if (!$data) {
            return null;
        }
        $mime = 'image/jpeg';
        return "data:{$mime};base64," . base64_encode($data);
    }

    private function dataUrlToBinary(string $dataUrl): string
    {
        if (!preg_match('/^data:image\/(\w+);base64,(.+)$/', $dataUrl, $m)) {
            throw new RuntimeException('Invalid image data from AI.');
        }
        return base64_decode($m[2]);
    }
}
