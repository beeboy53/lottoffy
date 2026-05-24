<?php
require_once __DIR__ . '/../vendor/autoload.php';

use CoinPayments\Coinpayments;

// Check if class exists
if (class_exists('CoinPayments\Coinpayments')) {
    echo "CoinPayments class found!";
} else {
    echo "Class NOT found!";
}
