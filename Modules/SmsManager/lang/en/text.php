<?php

return [

    // SMS gateway settings
    'sms_gateway'        => 'SMS Gateway',
    'sms_url'             => 'API URL',
    'sms_url_help'        => 'The GET endpoint of your SMS gateway provider.',
    'sms_username'        => 'Username',
    'sms_password'        => 'Password / API Key',
    'sms_sender'          => 'Sender ID',
    'sms_accusage'        => 'Account Usage / Route',

    // WhatsApp (Interakt) settings
    'whatsapp_gateway'              => 'WhatsApp (Interakt)',
    'interakt_api_key'              => 'Interakt API Key',
    'interakt_login_otp_template'   => 'Login OTP Template Name',
    'interakt_login_otp_template_help' => 'An Interakt template approved to take [code] as its sole body value.',
    'interakt_default_country_code' => 'Default Country Code',

    // Test actions
    'send_test_sms'            => 'Send Test SMS',
    'send_test_sms_help'       => 'Sends a sample OTP-style message using the saved SMS gateway settings.',
    'send_test_whatsapp'       => 'Send Test WhatsApp OTP',
    'send_test_whatsapp_help'  => 'Sends a sample OTP template message using the saved Interakt settings.',
    'test_mobile'               => 'Test Mobile Number',

];
