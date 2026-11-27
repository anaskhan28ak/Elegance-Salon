<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../includes/openrouter_client.php';

$input = json_decode(file_get_contents('php://input'), true);
$message = strtolower($input['message'] ?? '');
$originalMessage = trim($input['message'] ?? '');
$theme = $input['theme'] ?? 'female';

if ($message === '') {
    echo json_encode(['error' => 'No message provided']);
    exit();
}

$isMale = ($theme === 'male');
$salonName = $isMale ? 'Elegance Barber' : 'Elegance Salon';

$replies = [
    'haircut' => $isMale
        ? 'Men\'s Hair Cut starts at Rs. 500. We also offer beard trim (Rs. 300) and hot towel shave (Rs. 700).'
        : 'Women\'s Hair Cut starts at Rs. 1000. We also offer Hair Spa (Rs. 2500) and styling packages.',
    'beard' => $isMale
        ? 'Beard Trim is Rs. 300 and Beard Styling is one of our specialties. Book from the Book page!'
        : 'Beard services are available at our Men Salon. Switch theme to Men Salon for grooming services.',
    'price' => $isMale
        ? 'Men\'s prices: Hair Cut Rs. 500 | Beard Trim Rs. 300 | Facial Rs. 1500 | Hair Color Rs. 2500'
        : 'Women\'s prices: Hair Cut Rs. 1000 | Hair Spa Rs. 2500 | Party Makeup Rs. 5000 | Bridal Makeup Rs. 25000',
    'book' => 'You can book from the Book page. Choose service, date, time, and staff member.',
    'makeup' => $isMale
        ? 'Makeup services are at our Women Salon. Switch to Women Salon theme for bridal and party makeup.'
        : 'We offer Party Makeup (Rs. 5000) and Bridal Makeup (Rs. 25000). Book a trial session today!',
    'facial' => $isMale
        ? 'Men\'s Facial is Rs. 1500 — deep cleansing and rejuvenating treatment.'
        : 'Facial treatments available. Check Services page for women\'s skincare options.',
    'spa' => $isMale
        ? 'Hair Spa is available at Women Salon. Men can try our Facial (Rs. 1500).'
        : 'Hair Spa is Rs. 2500 — restorative deep conditioning treatment.',
    'timing' => 'Working hours: Monday to Saturday 10:00 AM - 10:00 PM, Sunday 12:00 PM - 8:00 PM.',
    'address' => 'Address: ABC Salon, Gulshan-e-Iqbal, Karachi.',
    'gallery' => $isMale
        ? 'Our Men\'s Gallery shows haircuts, beard styles, and hair transformations.'
        : 'Our Gallery features bridal makeup, hairstyles, nail art, and hair coloring.',
    'membership' => 'Membership plans include discounts and priority booking. Open Membership to choose a plan.',
    'hello' => "Hello! I am {$salonName} AI. How can I help you today?",
    'help' => "I can help with {$salonName} services, prices, booking, timing, and gallery."
];

$reply = "I am {$salonName} AI. Ask me about services, prices, booking, or gallery.";
foreach ($replies as $key => $response) {
    if (strpos($message, $key) !== false) {
        $reply = $response;
        break;
    }
}

try {
    $client = new OpenRouterClient();
    if ($client->isConfigured()) {
        $reply = $client->generateChatReply($originalMessage, $theme);
    }
} catch (Exception $e) {
    error_log('Chatbot AI fallback: ' . $e->getMessage());
}

echo json_encode(['reply' => $reply]);
?>
