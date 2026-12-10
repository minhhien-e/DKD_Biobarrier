<?php
class AdminSeoMetaController extends AdminBaseController
{
 public function __construct(private SeoMetaServiceInterface $service){parent::__construct();}
 public function index():void{$this->renderAdmin('admin/seo-metas/index.php',['pageTitle'=>'SEO','pageHeading'=>'Quản lý SEO','activeMenu'=>'seo','items'=>$this->service->all()]);}
 public function edit(string $id):void{$this->renderAdmin('admin/seo-metas/form.php',['pageTitle'=>'SEO','pageHeading'=>'Chỉnh sửa SEO','activeMenu'=>'seo','item'=>$this->service->find((int)$id)]);}
 public function update(string $id):void{$this->verifyCsrf();$this->service->save($this->data(),(int)$id);$this->redirect('/admin/seo-metas');}
 public function create():void{$this->renderAdmin('admin/seo-metas/form.php',['pageTitle'=>'SEO','pageHeading'=>'Thêm SEO','activeMenu'=>'seo','item'=>null]);}
 public function store():void{$this->verifyCsrf();$this->service->save($this->data());$this->redirect('/admin/seo-metas');}
 private function data():array{return array_map(fn($v)=>trim((string)$v),array_merge(['page_key'=>'','title'=>'','description'=>'','keywords'=>'','canonical_url'=>'','robots'=>'index,follow','og_title'=>'','og_description'=>'','og_image'=>''],$_POST));}
}
