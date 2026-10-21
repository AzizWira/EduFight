<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;
use PDOException;
use function App\Support\{current_user, sanitize_user, pusher_settings, pusher_authorize, quiz_generate, room_create, room_join, room_resume, room_state, room_start, submit_answer, use_powerup, game_history, sql, fail};

class EduFightController extends Controller {
  public function me(Request $request){
    if($request->query('action')!=='me')return response()->json(['ok'=>false,'message'=>'Endpoint tidak ditemukan.'],404);
    return response()->json(['ok'=>true,'user'=>current_user(),'csrf'=>csrf_token(),'pusher'=>pusher_settings()])->header('Cache-Control','no-store');
  }
  public function handle(Request $request, LoginController $login){
    $action=(string)$request->query('action','');
    try {
      if($action==='pusher-auth'){
        if(!Auth::check())return response()->json(['message'=>'Login diperlukan'],401);
        return response()->json(pusher_authorize((int)Auth::id(),(string)$request->input('channel_name',''),(string)$request->input('socket_id','')));
      }
      if($action==='send-otp')return $login->sendOtp($request);
      if($action==='verify-otp')return $login->verifyOtp($request);
      if($action==='logout')return $login->logout($request);
      if(!Auth::check())return response()->json(['ok'=>false,'message'=>'Silakan login terlebih dahulu.'],401);
      $uid=(int)Auth::id();
      return match($action){
        'profile'=>$this->profile($request),
        'generate'=>response()->json(['ok'=>true]+quiz_generate($uid,(string)$request->input('topic',''),(string)$request->input('difficulty',''),(string)$request->input('type',''),(int)$request->input('count',0))),
        'create-room'=>response()->json(['ok'=>true,'room'=>room_create($uid,(int)$request->input('quizId',0))]),
        'join-room'=>response()->json(['ok'=>true,'room'=>room_join($uid,(string)$request->input('code',''))]),
        'resume-room'=>response()->json(['ok'=>true,'room'=>room_resume($uid,(int)$request->input('preferredRoomId',0))])->header('Cache-Control','no-store'),
        'room-state'=>response()->json(['ok'=>true,'room'=>room_state($uid,(int)$request->input('roomId',0))]),
        'start-room'=>$this->start($uid,$request),
        'submit-answer'=>response()->json(['ok'=>true,'answer'=>submit_answer($uid,(int)$request->input('roomId',0),(int)$request->input('questionId',0),(int)$request->input('selectedIndex',-1))]),
        'powerup'=>response()->json(['ok'=>true]+use_powerup($uid,(int)$request->input('roomId',0),(string)$request->input('type',''))),
        'history'=>response()->json(['ok'=>true,'answers'=>game_history($uid,(int)$request->input('roomId',0))]),
        'badges'=>$this->badges($uid),
        default=>response()->json(['ok'=>false,'message'=>'Endpoint tidak ditemukan.'],404)
      };
    }catch(\Illuminate\Http\Exceptions\HttpResponseException $e){throw $e;}
    catch(Throwable $e){
      Log::error('EduFight gagal',['action'=>$action,'error'=>$e->getMessage()]);
      return response()->json(['ok'=>false,'message'=>config('app.debug')?$e->getMessage():'Operasi gagal. Periksa konfigurasi server atau coba lagi.'],500);
    }
  }
  private function profile(Request $request){
    $validated=$request->validate(['name'=>'required|string|min:2|max:80']);
    $user=$request->user();$user->name=trim($validated['name']);$user->save();
    return response()->json(['ok'=>true,'user'=>current_user()]);
  }
  private function start(int $uid,Request $request){room_start($uid,(int)$request->input('roomId',0));return response()->json(['ok'=>true]);}
  private function badges(int $uid){
    $rows=sql('SELECT b.*,ub.awarded_at FROM badges b LEFT JOIN user_badges ub ON b.id=ub.badge_id AND ub.user_id=? ORDER BY b.id',[$uid])->fetchAll();
    $badges=array_map(static fn($b)=>['id'=>$b['id'],'name'=>$b['name'],'description'=>$b['description'],'icon'=>$b['icon'],'unlocked'=>$b['awarded_at']!==null,'xpReward'=>(int)$b['xp_reward']],$rows);
    return response()->json(['ok'=>true,'badges'=>$badges]);
  }
}
