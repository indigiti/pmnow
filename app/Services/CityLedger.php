<?php
declare(strict_types=1);
namespace PuneMirror\Services;
use PuneMirror\Core\JsonStore;
use PuneMirror\Core\UuidV7;
use InvalidArgumentException;

/** Evidence-first civic records. No automatic publication or invented progress. */
final class CityLedger
{
    public const STAGES=['proposed','approved','tender','awarded','construction','completed','operational','cancelled'];
    public const SOURCES=[
        'pmrda'=>['name'=>'PMRDA','url'=>'https://www.pmrda.gov.in/en/tender-notice/','host'=>'www.pmrda.gov.in'],
        'metro'=>['name'=>'Pune Metro','url'=>'https://punemetrorail.org/project-update','host'=>'punemetrorail.org'],
        'ogd'=>['name'=>'Open Government Data India','url'=>'https://www.data.gov.in/','host'=>'www.data.gov.in'],
    ];
    public function __construct(private readonly JsonStore $store){}
    public static function text(mixed $v,int $limit=500):string
    {
        return is_string($v)?mb_substr(trim(strip_tags($v)),0,$limit):'';
    }
    public static function url(mixed $v):string
    {
        $v=self::text($v,2048);$p=parse_url($v);
        if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user'])||isset($p['pass']))throw new InvalidArgumentException('A valid HTTPS source URL is required.');
        return $v;
    }
    public function projects():array
    {
        $rows=array_values(array_filter($this->store->all('city-projects'),static fn($r)=>($r['status']??'')==='published'));
        foreach($rows as &$row)$row['freshness']=self::freshness($row);
        unset($row);
        usort($rows,static fn($a,$b)=>strcmp($b['verified_at'],$a['verified_at']));
        return $rows;
    }
    public function allProjects():array{return $this->store->all('city-projects');}
    public static function freshness(array $row,?int $now=null):string
    {
        $now??=time();$ts=strtotime((string)($row['verified_at']??''));
        if($ts===false||$ts>$now)return 'unverified';
        return $now-$ts>30*86400?'stale':'recently reviewed';
    }
    public function project(array $input,string $actor):array
    {
        $title=self::text($input['title']??'');$authority=self::text($input['authority']??'',120);
        $stage=self::text($input['stage']??'',40);$evidence=self::url($input['source_url']??'');
        $date=self::text($input['verified_at']??'',30);$ts=strtotime($date);
        if(!$title||!$authority||!in_array($stage,self::STAGES,true)||$ts===false||$ts>time())throw new InvalidArgumentException('Title, authority, valid stage and past verification date are required.');
        $id=self::text($input['id']??'',36);
        $existing=$id&&UuidV7::isValid($id)?$this->store->get('city-projects',$id):null;
        if($id&&!$existing)throw new InvalidArgumentException('Unknown project.');
        $row=['id'=>$existing['id']??UuidV7::generate(),'title'=>$title,'authority'=>$authority,'stage'=>$stage,'source_url'=>$evidence,'verified_at'=>gmdate('c',$ts),'summary'=>self::text($input['summary']??'',4000),'area'=>self::text($input['area']??'',120),'deadline'=>self::text($input['deadline']??'',40),'budget'=>self::text($input['budget']??'',120),'status'=>($input['status']??'')==='hidden'?'hidden':'published','license'=>in_array(($input['license']??''),['CC-BY-4.0','GODL-India'],true)?$input['license']:'unconfirmed'];
        if(isset($existing['created_at']))$row['created_at']=$existing['created_at'];
        if(is_numeric($input['lat']??null)&&is_numeric($input['lon']??null)){
            $lat=(float)$input['lat'];$lon=(float)$input['lon'];
            if($lat<18.2||$lat>19.0||$lon<73.4||$lon>74.4)throw new InvalidArgumentException('Coordinates must be in the Pune region.');
            $row['lat']=$lat;$row['lon']=$lon;
        }
        $saved=$this->store->put('city-projects',$row);
        $this->store->appendEvent('city-project-history',['project_id'=>$saved['id'],'actor_id'=>$actor,'before'=>$existing,'after'=>$saved]);
        return $saved;
    }
    public function snapshot(string $source,array $data):array
    {
        if(!isset(self::SOURCES[$source])||($data['source']??'')!==$source||!preg_match('/^[a-f0-9]{64}$/',(string)($data['sha256']??'')))throw new InvalidArgumentException('Invalid source snapshot');
        $links=[];
        foreach(array_slice((array)($data['links']??[]),0,200) as $link){
            if(!is_array($link))continue;
            try{$url=self::url($link['url']??'');}catch(InvalidArgumentException){continue;}
            if(parse_url($url,PHP_URL_HOST)!==self::SOURCES[$source]['host'])continue;
            $links[]=['title'=>self::text($link['title']??'',300),'url'=>$url];
        }
        return $this->store->put('city-source-snapshots',['source'=>$source,'sha256'=>$data['sha256'],'links'=>$links,'status'=>'review_required','fetched_at'=>gmdate('c')]);
    }
    public function snapshots():array
    {
        $rows=$this->store->all('city-source-snapshots');
        usort($rows,static fn($a,$b)=>strcmp($b['fetched_at'],$a['fetched_at']));
        $out=[];foreach($rows as $r)if(!isset($out[$r['source']]))$out[$r['source']]=$r;
        return array_values($out);
    }
    public function geo():array
    {
        $features=[];
        foreach($this->projects() as $r)if(isset($r['lat'],$r['lon']))$features[]=['type'=>'Feature','geometry'=>['type'=>'Point','coordinates'=>[$r['lon'],$r['lat']]],'properties'=>['id'=>$r['id'],'title'=>$r['title'],'stage'=>$r['stage'],'source_url'=>$r['source_url'],'freshness'=>$r['freshness']]];
        return ['type'=>'FeatureCollection','features'=>$features];
    }
}
