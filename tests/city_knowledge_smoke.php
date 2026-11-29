<?php
require dirname(__DIR__).'/bootstrap/app.php';
use PuneMirror\Core\JsonStore;
use PuneMirror\Services\{CityLedger,CityKnowledge};
$root=sys_get_temp_dir().'/pmnow-knowledge-'.bin2hex(random_bytes(6));mkdir($root.'/data',0775,true);
$store=new JsonStore($root.'/data');$ledger=new CityLedger($store);$k=new CityKnowledge($store,$ledger);
function check($v){if(!$v)throw new RuntimeException('City knowledge regression');}
$p=$ledger->project(['title'=>'Baner bridge','authority'=>'Test','stage'=>'construction','source_url'=>'https://example.org/evidence','verified_at'=>gmdate('c'),'summary'=>'Bridge inspection'],'editor');
check(count($k->evidence('bridge'))===1);
$r=$k->submit(['title'=>'Road observation','body'=>'Private report for newsroom review only.'],'reader');
check(count($k->pending())===1&&$k->evidence('observation')===[]);
$k->moderate($r['id'],'reviewed','editor');check($k->pending()===[]);
echo "City knowledge smoke PASS\n";
