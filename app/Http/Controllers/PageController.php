<?php
namespace App\Http\Controllers;
class PageController extends Controller {
 public function home(){ return response()->view('edufight')->header('X-Content-Type-Options','nosniff')->header('Referrer-Policy','strict-origin-when-cross-origin')->header('Cache-Control','no-store'); }
}
