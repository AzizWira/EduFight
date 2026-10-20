<?php
/**
 * EduFight game SQL adapters. The HTTP/auth/mail infrastructure uses Laravel.
 * Existing deterministic game rules are kept in this namespaced engine.
 */
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Http;
use PDO;
use PDOStatement;
use RuntimeException;
function db(): PDO { return DB::connection()->getPdo(); }
function sql(string $query, array $params=[]): PDOStatement {
  $stmt=db()->prepare($query);$stmt->execute($params);return $stmt;
}
function envv(string $key,string $default=''):string {
  // Do not use env() after config:cache: all secrets accessed from config/services.php.
  return match($key){
    'GEMINI_API_KEY'=>(string)config('services.gemini.api_key'),
    'GEMINI_MODEL'=>(string)config('services.gemini.model','gemini-2.5-flash'),
    'PUSHER_APP_ID'=>(string)config('services.pusher.app_id'),
    'PUSHER_APP_KEY'=>(string)config('services.pusher.key'),
    'PUSHER_APP_SECRET'=>(string)config('services.pusher.secret'),
    'PUSHER_APP_CLUSTER'=>(string)config('services.pusher.cluster','ap1'),
    'APP_DEBUG'=>config('app.debug')?'true':'false',
    default=>$default,
  };
}
function clip(mixed $value,int $limit=255):string {
  $v=trim((string)$value);return mb_substr($v,0,$limit,'UTF-8');
}
function fail(string $message,int $status=400):never {
  throw new HttpResponseException(response()->json(['ok'=>false,'message'=>$message],$status));
}
function sanitize_user(array $user):array {
  $xp=(int)$user['xp'];return [
    'id'=>(int)$user['id'],'name'=>$user['name'],'email'=>$user['email'],'avatar'=>$user['avatar'],
    'xp'=>$xp,'level'=>1+intdiv($xp,500),'levelXp'=>$xp%500,
    'totalQuizzes'=>(int)$user['total_quizzes'],'wins'=>(int)$user['wins'],
    'correctAnswers'=>(int)$user['correct_answers'],'totalAnswers'=>(int)$user['total_answers']
  ];
}
function current_user():?array {
  $user=Auth::user();return $user?sanitize_user($user->toArray()):null;
}
function http_json(string $url,?array $body=null,array $headers=[]):array {
  $assoc=[];foreach($headers as $h){if(str_contains($h,':')){[$k,$v]=explode(':',$h,2);$assoc[trim($k)]=trim($v);}}
  $request=Http::withHeaders($assoc)->connectTimeout(8)->timeout(55);
  $response=$body===null?$request->get($url):$request->post($url,$body);
  if (!$response->successful()) {
    $status = $response->status();
    $reason = match ($status) {
      400 => 'Permintaan atau konfigurasi model tidak sesuai (HTTP 400).',
      401, 403 => 'API key ditolak atau akses Gemini tidak diizinkan (HTTP '.$status.').',
      404 => 'Model Gemini tidak ditemukan. Periksa GEMINI_MODEL (HTTP 404).',
      429 => 'Kuota/rate limit Gemini tercapai (HTTP 429). Coba lagi setelah kuota tersedia.',
      500, 502, 503, 504 => 'Layanan Gemini sedang tidak tersedia (HTTP '.$status.').',
      default => 'Layanan Gemini mengembalikan HTTP '.$status.'.',
    };
    throw new RuntimeException('Gemini API: '.$reason);
  }
  $json=$response->json();if(!is_array($json))throw new RuntimeException('Respons layanan tidak valid.');
  return $json;
}
