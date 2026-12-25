<?php
declare(strict_types=1);
// Copy OUTSIDE the document root to mims-private/config.php, chmod 600.
// Generate independent random values with: php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
return [
    'base_url' => 'https://members.example.org',
    'timezone' => 'Asia/Dhaka',
    'db' => ['host'=>'localhost','name'=>'member_management','user'=>'member_app','pass'=>'REPLACE'],
    'app_key' => 'REPLACE_WITH_BASE64_32_BYTES',
    'index_key' => 'REPLACE_WITH_DIFFERENT_BASE64_32_BYTES',
    'setup_token' => 'REPLACE_WITH_DIFFERENT_RANDOM_SECRET',
    'pdf_font_dir' => '', // optional private directory containing NotoSansBengali-Regular.ttf
    'dev_http' => false, // only honored on PHP's loopback development server
];
