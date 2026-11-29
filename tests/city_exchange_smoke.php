<?php
require dirname(__DIR__).'/bootstrap/app.php';
use PuneMirror\Core\{JsonStore,UuidV7};
use PuneMirror\Services\{CityLedger,CityExchange};
$root=sys_get_temp_dir().'/pmnow-exchange-'.bin2hex(random_bytes(6));mkdir($root.'/data',0775,true);
$s=new JsonStore($root.'/data');$l=new CityLedger($s);$e=new CityExchange($s,$l);
function check($v){if(!$v)throw new RuntimeException('City exchange regression');}
$p=['title'=>'Test bridge','authority'=>'Test authority','stage'=>'construction','source_url'=>'https://example.org/evidence','verified_at'=>gmdate('c')];
$l->project($p,'actor');$l->project($p+['license'=>'CC-BY-4.0'],'actor');
check(count($e->openData()['records'])===1);
$e->listing(['kind'=>'business','title'=>'Test business','url'=>'https://example.org','sponsored'=>'1'],'actor');
check(count($e->directory())===1&&$e->directory()[0]['sponsored']===true);
$id=UuidV7::generate();$e->membership($id,['email'=>'test@example.org','consent'=>true]);check($e->membershipStatus($id)==='interest');$e->membership($id,['withdraw'=>true]);check($e->membershipStatus($id)==='none');
echo "City exchange smoke PASS\n";
