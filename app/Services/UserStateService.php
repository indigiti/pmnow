<?php
namespace PuneMirror\Services;

use PuneMirror\Contracts\UserStateRepository;
use PuneMirror\Core\Session;
use PuneMirror\Core\UuidV7;

final class UserStateService
{
    public function __construct(private readonly UserStateRepository $repo) {}

    public function currentUser(): array
    {
        Session::start();
        $id = Session::get('user_id');
        if ($id && ($user = $this->repo->user($id))) return $user;
        $user = $this->repo->saveUser([
            'id' => UuidV7::generate(),
            'name' => 'Pune Reader',
            'email' => null,
            'role' => 'reader',
            'preferences' => ['city' => 'Pune', 'areas' => [], 'channels' => [], 'behavioral_personalization' => false],
            'notification_preferences'=>[
                'enabled'=>true,'breaking'=>true,'following'=>true,'area_alerts'=>true,'topic_alerts'=>true,
                'morning_digest'=>false,'evening_digest'=>false,'weekend_digest'=>false,'timezone'=>'Asia/Kolkata'
            ],
        ]);
        Session::put('user_id', $user['id']);
        return $user;
    }

    public function state(): array
    {
        $user = $this->currentUser();
        return [
            'user' => $user,
            'bookmark_story_ids' => array_values(array_column($this->repo->bookmarks($user['id']), 'story_id')),
            'follow_story_ids' => array_values(array_column($this->repo->follows($user['id']), 'story_id')),
        ];
    }

    public function toggleBookmark(string $storyId): bool
    {
        return $this->repo->toggleBookmark($this->currentUser()['id'], $storyId);
    }

    public function toggleFollow(string $storyId): bool
    {
        return $this->repo->toggleFollow($this->currentUser()['id'], $storyId);
    }

    public function updatePreferences(array $preferences): array
    {
        $user=$this->currentUser();
        $current=(array)($user['preferences']??[]);
        $areas=$this->cleanList((array)($preferences['areas']??$current['areas']??[]));
        $channels=$this->cleanList((array)($preferences['channels']??$current['channels']??[]));
        $learning=array_key_exists('behavioral_personalization',$preferences)
            ? $preferences['behavioral_personalization']===true
            : ($current['behavioral_personalization']??false)===true;
        $user['preferences']=[
            'city'=>(string)($current['city']??'Pune'),
            'areas'=>$areas,
            'channels'=>$channels,
            'behavioral_personalization'=>$learning,
        ];
        if(!$learning || ($preferences['reset_reading_interests']??false)===true)unset($user['reading_interests']);
        return $this->repo->saveUser($user);
    }

    /** Bounded, opt-in story affinity. No search strings, referrers or GPS are retained here. */
    public function recordReadingInterest(array $story,string $event):void
    {
        $weight=match($event){'story_open'=>1,'story_read_50'=>2,'story_read_90'=>3,default=>0};
        if(!$weight || ($story['status']??'')!=='published' || !empty($story['is_sample']))return;
        $id=(string)($story['id']??'');
        if(!UuidV7::isValid($id))return;
        $user=$this->currentUser();
        if(($user['preferences']['behavioral_personalization']??false)!==true)return;
        $now=time();$history=(array)($user['reading_interests']??[]);
        $history=array_filter($history,static fn($r)=>is_array($r) && (int)($r['at']??0)>=$now-30*86400);
        $previous=$history[$id]??[];
        // Repeated opens do not accumulate unlimited weight or refresh the same story every request.
        if((int)($previous['weight']??0)>=$weight && (int)($previous['at']??0)>=$now-86400)return;
        $topics=array_values(array_unique(array_filter(array_map('strval',array_column($story['categories']??[],'id')))));
        $areas=array_values(array_unique(array_filter(array_map(static fn($r)=>in_array($r['slug']??'',['pune','pcmc'],true)?'':(string)($r['id']??''),$story['locations']??[]))));
        $history[$id]=['at'=>$now,'weight'=>max($weight,(int)($previous['weight']??0)),'topics'=>array_slice($topics,0,8),'areas'=>array_slice($areas,0,8)];
        uasort($history,static fn($a,$b)=>(int)$b['at']<=>(int)$a['at']);
        $user['reading_interests']=array_slice($history,0,40,true);
        $this->repo->saveUser($user);
    }

    public function updateNotificationPreferences(array $preferences):array
    {
        $user=$this->currentUser();
        $current=array_merge([
            'enabled'=>true,'breaking'=>true,'following'=>true,'area_alerts'=>true,'topic_alerts'=>true,
            'morning_digest'=>false,'evening_digest'=>false,'weekend_digest'=>false,'timezone'=>'Asia/Kolkata'
        ],(array)($user['notification_preferences']??[]));
        foreach(['enabled','breaking','following','area_alerts','topic_alerts','morning_digest','evening_digest','weekend_digest'] as $field){
            if(array_key_exists($field,$preferences))$current[$field]=(bool)$preferences[$field];
        }
        if(isset($preferences['timezone'])&&is_string($preferences['timezone'])){
            try{new \DateTimeZone($preferences['timezone']);$current['timezone']=$preferences['timezone'];}catch(\Throwable){}
        }
        $user['notification_preferences']=$current;
        return $this->repo->saveUser($user);
    }

    private function cleanList(array $values):array
    {
        $out=[];
        foreach($values as $value){
            $value=trim((string)$value);
            if($value===''||mb_strlen($value)>60)continue;
            $out[strtolower($value)]=$value;
            if(count($out)>=12)break;
        }
        return array_values($out);
    }
}
