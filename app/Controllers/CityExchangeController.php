<?php
declare(strict_types=1);
namespace PuneMirror\Controllers;
use PuneMirror\Core\{Request,Response,View};
use PuneMirror\Services\{CityExchange,AdminAuthService,UserStateService,SeoService};
final class CityExchangeController
{
    public function __construct(private readonly CityExchange $exchange,private readonly AdminAuthService $auth,private readonly UserStateService $users,private readonly SeoService $seo,private readonly View $view){}
    public function page():never
    {
        $state=$this->users->state();
        $data=['listings'=>$this->exchange->directory(),'membership'=>$this->exchange->membershipStatus($state['user']['id']),'userState'=>$state,'activeNav'=>'explore','seo'=>$this->seo->site('Pune Life | PMNow','Local events and business directory','/city-life')];
        header('Cache-Control: private, no-store');
        Response::html($this->view->render('layout',$data+['content'=>$this->view->render('pages/city-life',$data)]));
    }
    public function membership(Request $r):never
    {
        try{$row=$this->exchange->membership($this->users->currentUser()['id'],$r->body);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_INTEREST',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/city-life'));exit;}
        Response::json($row);
    }
    public function listing(Request $r):never
    {
        if(!$this->auth->can('sources.manage'))Response::error('FORBIDDEN','Admin permission required',403);
        try{$row=$this->exchange->listing($r->body,$this->auth->require('sources.manage')['id']);}
        catch(\InvalidArgumentException $e){Response::error('INVALID_LISTING',$e->getMessage(),422);}
        if(isset($r->body['_form'])){header('Location: '.pm_url('/admin/city-life'));exit;}
        Response::json($row,201);
    }
    public function admin():never
    {
        if(!$this->auth->can('sources.manage'))Response::error('FORBIDDEN','Admin permission required',403);
        Response::html($this->view->render('admin/city-life',['listings'=>$this->exchange->directory(),'interestCount'=>$this->exchange->interestCount()]));
    }
    public function openData():never{Response::json($this->exchange->openData());}
    public function governance():never
    {
        $data=['userState'=>$this->users->state(),'activeNav'=>'explore','seo'=>$this->seo->site('Editorial principles | PMNow','Editorial standards, corrections and data use','/principles')];
        Response::html($this->view->render('layout',$data+['content'=>$this->view->render('pages/principles',$data)]));
    }
}
