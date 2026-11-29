<?php
declare(strict_types=1);
namespace PuneMirror\Controllers;
use PuneMirror\Core\{Request,Response,View};
use PuneMirror\Services\{CityKnowledge,CityLedger,AdminAuthService,UserStateService,SeoService};
final class CityKnowledgeController
{
    public function __construct(private readonly CityKnowledge $knowledge,private readonly AdminAuthService $auth,private readonly UserStateService $users,private readonly SeoService $seo,private readonly View $view){}
    public function page(Request $r):never
    {
        $q=CityLedger::text($r->query['q']??'',160);
        $data=['q'=>$q,'results'=>$this->knowledge->evidence($q),'activeNav'=>'explore','userState'=>$this->users->state(),'seo'=>$this->seo->privatePage('Ask Pune | PMNow','/ask-pune')];
        Response::html($this->view->render('layout',$data+['content'=>$this->view->render('pages/ask-pune',$data)]));
    }
    public function submit(Request $r):never
    {
        try{$row=$this->knowledge->submit($r->body,(string)$this->users->currentUser()['id']);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_SUBMISSION',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/ask-pune?submitted=1'));exit;}
        Response::json(['id'=>$row['id'],'status'=>'pending'],201);
    }
    private function editor():array
    {
        if(!$this->auth->can('content.review'))Response::error('FORBIDDEN','Newsroom permission required',403);
        return $this->auth->require('content.review');
    }
    public function inbox():never{$this->editor();Response::html($this->view->render('admin/city-inbox',['rows'=>$this->knowledge->pending()]));}
    public function moderate(Request $r,string $id):never
    {
        $actor=$this->editor();
        try{$row=$this->knowledge->moderate($id,(string)($r->body['action']??''),$actor['id']);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_REVIEW',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/admin/city-inbox'));exit;}
        Response::json(['id'=>$row['id'],'status'=>$row['status']]);
    }
    public function translation(Request $r):never
    {
        if(!$this->auth->can('content.approve'))Response::error('FORBIDDEN','Approval permission required',403);
        $actor=$this->auth->require('content.approve');
        try{$row=$this->knowledge->translation($r->body,$actor['id']);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_TRANSLATION',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/admin/city-inbox'));exit;}
        Response::json(['id'=>$row['id']],201);
    }
    public function translations(string $id):never{Response::json($this->knowledge->translations($id));}
    public function translationPage(string $id):never
    {
        $rows=$this->knowledge->translations($id);
        $data=['rows'=>$rows,'activeNav'=>'explore','userState'=>$this->users->state(),'seo'=>$this->seo->privatePage('Reviewed translations | PMNow','/translations/'.$id)];
        Response::html($this->view->render('layout',$data+['content'=>$this->view->render('pages/translations',$data)]));
    }
}
