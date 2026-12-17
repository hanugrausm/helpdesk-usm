<?php
// Use on your own laptop. Never commit or share generated secrets.
if (PHP_SAPI !== 'cli') {
    exit;
}
echo "APP_KEY=base64:".base64_encode(random_bytes(32)).PHP_EOL;
echo "APP_ENV=production\nAPP_DEBUG=false\nAPP_LOCALE=id\nPORT=8080\nHELPDESK_ONLINE_SEED=true\n";
foreach (['ADMIN', 'PETUGAS', 'SARI', 'ALYA', 'BIMA'] as $role) {
    echo 'HELPDESK_'.$role.'_PASSWORD='.bin2hex(random_bytes(16)).PHP_EOL;
}
