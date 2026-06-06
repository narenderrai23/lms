<?php

return [

    // Email templates
    'name'          => 'Name',
    'key'           => 'Key',
    'key_help'      => 'Lowercase machine key used in code (letters, numbers, underscores).',
    'subject'       => 'Subject',
    'body'          => 'Body (HTML)',
    'body_help'     => 'HTML body. Available placeholders:',
    'status'        => 'Status',
    'updated_at'    => 'Updated At',
    'action'        => 'Action',
    'preview'       => 'Preview',
    'send_test'     => 'Send Test Email',
    'send_test_help' => 'Sends the template rendered with sample data using the current mail configuration.',

    // Mail settings
    'mailer'        => 'Mailer',
    'mailer_help'   => 'Transport used to send mail. Use "log" to write emails to the log file instead of sending.',
    'host'          => 'SMTP Host',
    'port'          => 'SMTP Port',
    'username'      => 'SMTP Username',
    'password'      => 'SMTP Password',
    'encryption'    => 'Encryption',
    'from_address'  => 'From Address',
    'from_name'     => 'From Name',

];
