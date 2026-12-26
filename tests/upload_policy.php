<?php
declare(strict_types=1);

if (!extension_loaded('gd') || !extension_loaded('fileinfo')) {
    fwrite(STDERR, "GD and fileinfo extensions are required.\n");
    exit(1);
}
require_once dirname(__DIR__).'/app/forms.php';

function expect_image_failure(callable $call, string $label): void {
    try {
        $call();
    } catch (InvalidArgumentException $e) {
        return;
    }
    throw new RuntimeException('Expected validation failure: '.$label);
}

$jpeg = imagecreatetruecolor(64, 64);
ob_start();
imagejpeg($jpeg, null, 90);
$jpg = ob_get_clean();
imagedestroy($jpeg);
if (!is_string($jpg)) {
    throw new RuntimeException('Failed to create synthetic JPEG.');
}
[$type, $data] = image_process_bytes($jpg);
if ($type !== 'image/jpeg' || substr($data, 0, 3) !== "\xFF\xD8\xFF") {
    throw new RuntimeException('JPEG normalization failed.');
}

$pngImage = imagecreatetruecolor(64, 64);
ob_start();
imagepng($pngImage);
$png = ob_get_clean();
imagedestroy($pngImage);
[$pngType, $normalizedPng] = image_process_bytes($png);
if ($pngType !== 'image/jpeg' || substr($normalizedPng, 0, 3) !== "\xFF\xD8\xFF") {
    throw new RuntimeException('PNG was not normalized to JPEG.');
}

expect_image_failure(fn() => image_process_bytes('not an image'), 'corrupt content');
expect_image_failure(fn() => image_process_bytes(str_repeat('X', 10 * 1024 * 1024 + 1)), 'raw 10 MiB cap');

$wide = imagecreatetruecolor(6001, 1);
ob_start();
imagepng($wide);
$wideBytes = ob_get_clean();
imagedestroy($wide);
expect_image_failure(fn() => image_process_bytes($wideBytes), '6000 pixel width cap');

echo "Upload normalization tests passed.\n";
