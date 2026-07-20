<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/src/sms_config.php';

use AfricasTalking\SDK\AfricasTalking;

try {

    $AT = new AfricasTalking(AT_USERNAME, AT_API_KEY);

    $sms = $AT->sms();

    $result = $sms->send([
        'to' => '+254716907524',   // Replace with your phone number
        'message' => 'Hello! This is a test SMS from my Library Reminder System.'
    ]);

    echo "<pre>";
    print_r($result);
    echo "</pre>";

} catch (Exception $e) {

    echo "ERROR: " . $e->getMessage();
}