<?php
namespace App\Support;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;
function pusher_settings():array {
  return ['key'=>envv('PUSHER_APP_KEY'),'cluster'=>envv('PUSHER_APP_CLUSTER','ap1'),
   'enabled'=>envv('PUSHER_APP_ID')!==''&&envv('PUSHER_APP_KEY')!==''&&envv('PUSHER_APP_SECRET')!==''];
}
function pusher_event(int $roomId,string $event='room-updated'):void {
  if(!pusher_settings()['enabled'])return;
  $id=envv('PUSHER_APP_ID');$key=envv('PUSHER_APP_KEY');$secret=envv('PUSHER_APP_SECRET');
  $cluster=envv('PUSHER_APP_CLUSTER','ap1');$path="/apps/{$id}/events";
  $body=json_encode(['name'=>$event,'channels'=>['private-room.'.$roomId],
    'data'=>json_encode(['at'=>time()],JSON_THROW_ON_ERROR)],JSON_THROW_ON_ERROR);
  $query=['auth_key'=>$key,'auth_timestamp'=>(string)time(),'auth_version'=>'1.0','body_md5'=>md5($body)];
  ksort($query);$qs=http_build_query($query,'','&',PHP_QUERY_RFC3986);
  $signature=hash_hmac('sha256',"POST\n{$path}\n{$qs}",$secret);
  $url="https://api-{$cluster}.pusher.com{$path}?{$qs}&auth_signature={$signature}";
  try {
    $res=Http::withBody($body,'application/json')->connectTimeout(4)->timeout(10)->post($url);
    if(!$res->successful())Log::warning('Pusher gagal', ['status'=>$res->status(),'room_id'=>$roomId]);
  }catch(Throwable $e){Log::warning('Pusher gagal',['room_id'=>$roomId,'error'=>$e->getMessage()]);}
}
function pusher_authorize(int $uid,string $channel,string $socket):array {
  if(!preg_match('/^private-room\.(\d+)$/',$channel,$matches))fail('Channel tidak valid.',403);
  if(!preg_match('/^\d+\.\d+$/',$socket))fail('Socket tidak valid.',400);
  $joined=sql('SELECT 1 FROM room_players WHERE room_id=? AND user_id=?',[(int)$matches[1],$uid])->fetchColumn();
  if(!$joined)fail('Kamu bukan anggota room.',403);
  $key=envv('PUSHER_APP_KEY');$secret=envv('PUSHER_APP_SECRET');
  if(!$key||!$secret)fail('Pusher belum dikonfigurasi.',503);
  return ['auth'=>$key.':'.hash_hmac('sha256',$socket.':'.$channel,$secret)];
}
