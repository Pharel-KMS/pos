<?php
namespace SmartPOS\Controllers;
use SmartPOS\Core\Controller;
final class MoreController extends Controller { public function index(): void { $this->requireLogin(); render('more/index',['title'=>'More']); } }
