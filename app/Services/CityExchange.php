<?php
declare(strict_types=1);
namespace PuneMirror\Services;
use PuneMirror\Core\{JsonStore,UuidV7};
use InvalidArgumentException;
/** Commercial records are separate from editorial ranking. No payment or paid membership is inferred. */
final class CityExchange
{
    public function __construct(private readonly JsonStore $store,private readonly CityLedger $ledger){}
    public function directory():array
    {
        $rows=[];
        foreach($this->store->all('city-listings') as $r){
            if(($r['status']??'')!=='published')continue;
            if(($r['kind']??'')==='event'&&strtotime((string)($r['ends_at']??''))<time())continue;
            $rows[]=$r;
        }
        usort($rows,static fn($a,$b)=>strcmp($b['updated_at'],$a['updated_at']));
        return $rows;
    }
    public function listing(array $input,string $actor):array
    {
        $kind=$input['kind']??'';$title=CityLedger::text($input['title']??'',180);
        if(!in_array($kind,['business','event'],true)||!$title)throw new InvalidArgumentException('Listing kind and title required.');
        $id=CityLedger::text($input['id']??'',36);
        $existing=$id&&UuidV7::isValid($id)?$this->store->get('city-listings',$id):null;
        if($id&&!$existing)throw new InvalidArgumentException('Unknown listing');
        $r=['id'=>$existing['id']??UuidV7::generate(),'kind'=>$kind,'title'=>$title,'description'=>CityLedger::text($input['description']??'',1000),'area'=>CityLedger::text($input['area']??'',100),'url'=>CityLedger::url($input['url']??''),'sponsored'=>in_array($input['sponsored']??false,[true,'1'],true),'status'=>($input['status']??'')==='hidden'?'hidden':'published'];
        if(isset($existing['created_at']))$r['created_at']=$existing['created_at'];
        if($kind==='event'){
            $start=strtotime(CityLedger::text($input['starts_at']??'',60));$end=strtotime(CityLedger::text($input['ends_at']??'',60));
            if(!$start||!$end||$end<$start)throw new InvalidArgumentException('Valid event start and end required.');
            $r['starts_at']=gmdate('c',$start);$r['ends_at']=gmdate('c',$end);
        }
        $r=$this->store->put('city-listings',$r);
        $this->store->appendEvent('city-listings',['listing_id'=>$r['id'],'actor_id'=>$actor,'status'=>$r['status']]);
        return $r;
    }
    public function membership(string $reader,array $input):array
    {
        // Explicitly an expression of interest, never a charge, subscription or paid entitlement.
        $existing=$this->store->get('city-membership-interest',$reader);
        if(($input['withdraw']??false)===true||($input['withdraw']??'')==='1'){
            $this->store->delete('city-membership-interest',$reader);
            return ['status'=>'withdrawn'];
        }
        if(!in_array($input['consent']??false,[true,'1'],true))throw new InvalidArgumentException('Consent is required.');
        $email=CityLedger::text($input['email']??'',254);
        if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Valid email required.');
        $r=['id'=>$reader,'email'=>$email,'status'=>'interest','consented_at'=>gmdate('c')];
        if(isset($existing['created_at']))$r['created_at']=$existing['created_at'];
        $this->store->put('city-membership-interest',$r);
        return ['status'=>'interest'];
    }
    public function membershipStatus(string $reader):string
    {return $this->store->get('city-membership-interest',$reader)?'interest':'none';}
    public function interestCount():int{return count($this->store->all('city-membership-interest'));}
    public function openData():array
    {
        $rows=[];
        foreach($this->ledger->projects() as $p){
            if(!in_array($p['license']??'',['CC-BY-4.0','GODL-India'],true))continue;
            $rows[]=array_intersect_key($p,array_flip(['id','title','authority','stage','area','verified_at','source_url','license','freshness','lat','lon']));
        }
        return ['schema_version'=>1,'attribution'=>'Each record carries its source and applicable reuse license. PMNow editorial prose is excluded.','records'=>$rows];
    }
}
