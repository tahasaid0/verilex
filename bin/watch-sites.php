<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';
if(!schemaReady() || !watchReady()){fwrite(STDERR,"Önce veritabanı güncellemesini uygulayın.\n");exit(1);}
echo json_encode(runWatch(),JSON_THROW_ON_ERROR).PHP_EOL;
