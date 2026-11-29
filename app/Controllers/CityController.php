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
    public function acquire(string $source):never
    {
        $this->editor();
        if(!isset(CityLedger::SOURCES[$source]))Response::error('NOT_FOUND','Unknown source',404);
        try{Response::json($this->python->get('/v1/civic/sources/'.$source)['data']);}
        catch(\Throwable){Response::error('SOURCE_UNAVAILABLE','Official source unavailable; no data published',503);}
    }
    public function admin():never
    {
        $this->editor();
        $data=['projects'=>$this->ledger->projects(),'sources'=>CityLedger::SOURCES];
        Response::html($this->view->render('admin/city',$data));
    }
}
