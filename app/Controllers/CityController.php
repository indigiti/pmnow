<?php
declare(strict_types=1);
namespace PuneMirror\Controllers;
use PuneMirror\Core\{Request,Response,View,PythonClient,Session};
use PuneMirror\Services\{CityLedger,AdminAuthService,UserStateService,SeoService};
final class CityController
{
    public function __construct(private readonly CityLedger $ledger,private readonly AdminAuthService $auth,private readonly UserStateService $users,private readonly SeoService $seo,private readonly View $view,private readonly PythonClient $python){}
    public function page():never
    {
        $data=['projects'=>$this->ledger->projects(),'sources'=>CityLedger::SOURCES,'activeNav'=>'explore','userState'=>$this->users->state(),'seo'=>$this->seo->site('Pune Progress | PMNow','Source-linked civic project tracker','/progress')];
        Response::html($this->view->render('layout',$data+['content'=>$this->view->render('pages/progress',$data)]));
    }
    public function api():never{Response::json($this->ledger->projects());}
    public function geo():never{Response::json($this->ledger->geo());}
    private function editor():array
    {
        if(!$this->auth->can('utility.manage'))Response::error('FORBIDDEN','Newsroom permission required',403);
        return $this->auth->require('utility.manage');
    }
    public function save(Request $r):never
    {
        $actor=$this->editor();
        try{$row=$this->ledger->project($r->body,(string)$actor['id']);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_PROJECT',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/admin/city'));exit;}
        Response::json($row,201);
    }
    public function rss():never
    {
        header('Content-Type: application/rss+xml; charset=utf-8');
        $x=static fn($v)=>htmlspecialchars((string)$v,ENT_XML1|ENT_QUOTES,'UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Pune Progress</title><link>'.$x(pm_absolute_url('/progress')).'</link><description>Reviewed Pune infrastructure records</description>';
        foreach(array_slice($this->ledger->projects(),0,50) as $p){
            $url=pm_absolute_url('/progress').'#project-'.$p['id'];
            echo '<item><title>'.$x($p['title']).'</title><link>'.$x($url).'</link><guid isPermaLink="false">'.$x($p['id'].'-'.$p['updated_at']).'</guid><description>'.$x($p['stage'].' · '.$p['freshness'].' · '.$p['source_url']).'</description><pubDate>'.gmdate(DATE_RSS,strtotime($p['verified_at'])).'</pubDate></item>';
        }
        echo '</channel></rss>';exit;
    }
    public function acquire(string $source,?Request $request=null):never
    {
        $this->editor();
        if(!isset(CityLedger::SOURCES[$source]))Response::error('NOT_FOUND','Unknown source',404);
        try{$row=$this->ledger->snapshot($source,$this->python->get('/v1/civic/sources/'.$source)['data']);
            if(isset($request?->body['_form'])){header('Location: '.pm_url('/admin/city'));exit;}
            Response::json($row,201);}
        catch(\Throwable){Response::error('SOURCE_UNAVAILABLE','Official source unavailable; no data published',503);}
    }
    public function admin():never
    {
        $this->editor();
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
        $data=['projects'=>$this->ledger->allProjects(),'sources'=>CityLedger::SOURCES,'snapshots'=>$this->ledger->snapshots()];
        Response::html($this->view->render('admin/city',$data));
    }
}
