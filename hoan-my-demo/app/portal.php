<?php

declare(strict_types=1);

define('STAFF_PORTAL', getenv('HOANMY_PORTAL') === 'staff');

function portalNotFound(): never
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Không tìm thấy trang.');
}
