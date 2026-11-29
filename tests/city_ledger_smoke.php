<?php
require dirname(__DIR__).'/bootstrap/app.php';
use PuneMirror\Core\JsonStore;
use PuneMirror\Services\CityLedger;
$root=sys_get_temp_dir().'/pmnow-city-'.bin2hex(random_bytes(6));mkdir($root.'/data',0775,true);
$s=new CityLedger(new JsonStore($root.'/data'));
function check($v){if(!$v)throw new RuntimeException('City ledger regression');}
check($s->projects()===[]);
$p=$s->project(['title'=>'Test project','authority'=>'Test authority','stage'=>'construction','source_url'=>'https://example.org/source','verified_at'=>gmdate('c'),'lat'=>18.52,'lon'=>73.85],'test');
check(count($s->projects())===1&&count($s->geo()['features'])===1);
check(CityLedger::freshness(['verified_at'=>gmdate('c',time()-40*86400)])==='stale');
try{$s->project(['source_url'=>'javascript:alert(1)'],'test');throw new RuntimeException('Invalid URL accepted');}catch(InvalidArgumentException){}
echo "City ledger smoke PASS\n";
