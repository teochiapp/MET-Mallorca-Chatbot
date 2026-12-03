<?php
define('ABSPATH', true);
define('MET_CHATBOT_PLUGIN_DIR', __DIR__ . '/');

require_once 'includes/class-pricing-engine.php';
require_once 'includes/class-translations.php'; // wait, class-translations might not be fully mockable, let's see.

// Try to instantiate and test
try {
    $engine = new MET_Pricing_Engine();
    $booking = [
        'origin' => 'Magalluf',
        'destination' => 'PMI aeropuerto',
        'passengers' => 2
    ];
    $result = $engine->calculate_price($booking);
    print_r($result);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
