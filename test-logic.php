<?php

class TestPricing {
    private function is_airport($location) {
        $location_lower = strtolower($location);
        $res = (strpos($location_lower, 'airport') !== false || 
                strpos($location_lower, 'aeropuerto') !== false ||
                strpos($location_lower, 'pmi') !== false);
        echo "is_airport('$location') = " . ($res ? 'TRUE' : 'FALSE') . "\n";
        return $res;
    }

    public function test() {
        $origin = "Magalluf";
        $destination = "Aeropuerto de Palma";

        if ($this->is_airport($destination) && !$this->is_airport($origin)) {
            $location = $origin;
        } else {
            $location = $destination;
        }

        echo "Location is: $location\n";
    }
}

$t = new TestPricing();
$t->test();
