<?php
declare(strict_types=1);
namespace PuneMirror\Services;
use PuneMirror\Core\{JsonStore,UuidV7};
use InvalidArgumentException;
final class CityKnowledge
{
    public function __construct(private readonly JsonStore $store,private readonly CityLedger $ledger){}
    public function evidence(string $query):array
    {
        $query=CityLedger::text($query,160);
        if(mb_strlen($query)<3)return [];
        $terms=array_values(array_filter(preg_split('/\s+/u',mb_strtolower($query))?:[],static fn($v)=>mb_strlen($v)>=3&&!in_array($v,['the','and','what','how','when','where','for','about','pune'],true)));
        if(!$terms)$terms=[mb_strtolower($query)];
        $rows=[];
        foreach($this->ledger->projects() as $p){
            $rows[]=['kind'=>'project','id'=>$p['id'],'title'=>$p['title'],'excerpt'=>$p['summary'],'url'=>pm_url('/progress#project-'.$p['id']),'source_url'=>$p['source_url'],'date'=>$p['verified_at'],'area'=>$p['area']];
        }
        foreach($this->store->all('stories') as $s){
            if(($s['status']??'')!=='published'||($s['demo_fixture_suite']??'')==='pmnow-safe-demo-v1'||preg_match('/^\s*\[DEMO\]/i',(string)($s['headline']??'')))continue;
            $rows[]=['kind'=>'story','id'=>$s['id'],'title'=>(string)$s['headline'],'excerpt'=>CityLedger::text($s['deck']??$s['body']??'',500),'url'=>pm_story_path($s),'date'=>(string)($s['published_at']??'')];
        }
        foreach($rows as &$r){$hay=mb_strtolower($r['title'].' '.$r['excerpt'].' '.($r['area']??''));$r['score']=0;foreach(array_unique($terms) as $term)if(mb_strpos($hay,$term)!==false)$r['score']+=1;}
        unset($r);$rows=array_values(array_filter($rows,static fn($r)=>$r['score']>0));
        usort($rows,static fn($a,$b)=>($b['score']<=>$a['score'])?:strcmp($b['date'],$a['date']));
        return array_slice($rows,0,10);
    }
    public function submit(array $input,string $reader):array
    {
        $title=CityLedger::text($input['title']??'',160);$body=CityLedger::text($input['body']??'',4000);
        if(mb_strlen($title)<5||mb_strlen($body)<20)throw new InvalidArgumentException('Provide a clear title and at least 20 characters of information.');
        $area=CityLedger::text($input['area']??'',100);
        $source=CityLedger::text($input['source_url']??'',2048);
        if($source!=='')$source=CityLedger::url($source);
        // Private inbox: not part of public stories or search results.
        return $this->store->put('city-submissions',['reader_id'=>$reader,'title'=>$title,'body'=>$body,'area'=>$area,'source_url'=>$source,'status'=>'pending']);
    }
    public function pending():array{return array_values(array_filter($this->store->all('city-submissions'),static fn($r)=>($r['status']??'')==='pending'));}
    public function moderate(string $id,string $action,string $actor):array
    {
        if(!UuidV7::isValid($id)||!in_array($action,['reviewed','rejected'],true))throw new InvalidArgumentException('Invalid moderation request.');
        $r=$this->store->get('city-submissions',$id);
        if(!$r||$r['status']!=='pending')throw new InvalidArgumentException('Submission not pending.');
        $r['status']=$action;$r['reviewed_by']=$actor;$r['reviewed_at']=gmdate('c');
        return $this->store->put('city-submissions',$r);
    }
    public function translation(array $input,string $actor):array
    {
        $id=CityLedger::text($input['story_id']??'',36);$lang=$input['language']??'';
        if(!UuidV7::isValid($id)||!in_array($lang,['mr','hi','en'],true))throw new InvalidArgumentException('Invalid story or language.');
        $s=$this->store->get('stories',$id);
        if(!$s||($s['status']??'')!=='published')throw new InvalidArgumentException('Published story required.');
        $title=CityLedger::text($input['title']??'',500);$body=CityLedger::text($input['body']??'',20000);
        if(!$title||!$body)throw new InvalidArgumentException('Reviewed translation title and body required.');
        $r=$this->store->put('city-translations',['story_id'=>$id,'language'=>$lang,'title'=>$title,'body'=>$body,'source_updated_at'=>$s['updated_at']??null,'reviewed_by'=>$actor,'status'=>'published']);
        return $r;
    }
    public function translations(string $id):array
    {
        if(!UuidV7::isValid($id))return [];
        $s=$this->store->get('stories',$id);
        if(!$s||($s['status']??'')!=='published')return [];
        $rows=array_filter($this->store->all('city-translations'),static fn($r)=>($r['story_id']??'')===$id&&($r['status']??'')==='published'&&($r['source_updated_at']??null)===($s['updated_at']??null));
        usort($rows,static fn($a,$b)=>strcmp($b['updated_at'],$a['updated_at'])?:strcmp($b['id'],$a['id']));
        $out=[];foreach($rows as $r)if(!isset($out[$r['language']]))$out[$r['language']]=array_intersect_key($r,array_flip(['id','story_id','language','title','body','updated_at']));
        return array_values($out);
    }
}
