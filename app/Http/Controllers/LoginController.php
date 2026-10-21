<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use function App\Support\{current_user, fail, google_callback_for_host};
require_once __DIR__ . '/../../Support/OAuthOrigin.php';
class LoginController extends Controller {
  public function sendOtp(Request $request){
    $data=$request->validate(['email'=>'required|email:rfc|max:190']);
    $email=mb_strtolower(trim($data['email']));
    $ip=$request->ip()??'unknown';
    $key='otp:ip:'.hash('sha256',$ip);$emailKey='otp:email:'.hash('sha256',$email);
    if(RateLimiter::tooManyAttempts($key,12)||RateLimiter::tooManyAttempts($emailKey,5))fail('Batas pengiriman OTP tercapai. Coba lagi nanti.',429);
    $last=DB::table('email_otps')->where('email',$email)->latest('id')->first();
    if($last && \Carbon\Carbon::parse($last->created_at)->greaterThan(now()->subSeconds(60)))fail('Tunggu 60 detik sebelum meminta OTP baru.',429);
    $code=(string)random_int(100000,999999);
    try {
      Mail::html('<html><body style="font-family:Arial,sans-serif"><h2>EduFight</h2><p>Kode OTP kamu (berlaku 5 menit):</p><h1 style="letter-spacing:7px">'.htmlspecialchars($code,ENT_QUOTES,'UTF-8').'</h1><p>Jangan bagikan kode ini.</p></body></html>',function($m)use($email){$m->to($email)->subject('Kode OTP EduFight');});
    }catch(Throwable $e){Log::error('Gagal mengirim OTP',['error'=>$e->getMessage()]);fail('SMTP tidak dapat mengirim OTP. Hubungi pengelola.',503);}
    DB::table('email_otps')->insert(['email'=>$email,'code_hash'=>hash_hmac('sha256',$code,(string)config('app.key').$email),'expires_at'=>now()->addMinutes(5),'created_at'=>now()]);
    RateLimiter::hit($key,3600);RateLimiter::hit($emailKey,3600);
    return response()->json(['ok'=>true,'message'=>'OTP telah dikirim. Berlaku selama 5 menit.']);
  }
  public function verifyOtp(Request $request){
    $data=$request->validate(['email'=>'required|email:rfc|max:190','code'=>'required|digits:6','name'=>'nullable|string|max:80']);
    $email=mb_strtolower(trim($data['email']));
    $key='otpverify:'.hash('sha256',($request->ip()??'unknown').$email);
    if(RateLimiter::tooManyAttempts($key,15))fail('Terlalu banyak percobaan, coba lagi nanti.',429);
    RateLimiter::hit($key,3600);
    $uid=DB::transaction(function()use($data,$email){
      $otp=DB::table('email_otps')->where('email',$email)->orderByDesc('id')->lockForUpdate()->first();
      if(!$otp||$otp->consumed_at!==null||now()->greaterThan($otp->expires_at)||(int)$otp->attempts>=5)fail('OTP tidak berlaku. Silakan minta kode baru.',422);
      DB::table('email_otps')->where('id',$otp->id)->increment('attempts');
      $hash=hash_hmac('sha256',$data['code'],(string)config('app.key').$email);
      if(!hash_equals($otp->code_hash,$hash))return null; // Keep attempt increment after transaction commits
      DB::table('email_otps')->where('id',$otp->id)->update(['consumed_at'=>now()]);
      $user=User::firstOrCreate(['email'=>$email],['name'=>trim($data['name']??'')?:strstr($email,'@',true)]);
      return $user->id;
    });
    if(!$uid)fail('OTP salah.',422);
    Auth::loginUsingId($uid);$request->session()->regenerate();
    return response()->json(['ok'=>true,'user'=>current_user(),'csrf'=>csrf_token()]);
  }
  public function logout(Request $request){
    Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();
    return response()->json(['ok'=>true]);
  }
  /**
   * Return only operator-configured callback URLs. Never construct an OAuth redirect_uri
   * from an arbitrary Host or X-Forwarded-Host header.
   */
  private function googleCallbackUrls(): array {
    $urls = array_merge(
      [(string) config('services.google.redirect', '')],
      explode(',', (string) config('services.google.redirect_alternates', ''))
    );
    $result = [];
    foreach ($urls as $url) {
      $url = trim($url);
      $parts = parse_url($url);
      if (!$url || !is_array($parts) || !isset($parts['scheme'], $parts['host'], $parts['path'])) continue;
      $scheme = strtolower($parts['scheme']);
      $host = strtolower($parts['host']);
      if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) continue;
      if ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1'], true))) continue;
      $result[] = $url;
    }
    return array_values(array_unique($result));
  }

  private function originForCallback(string $url): string {
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) return '';
    $port = isset($parts['port']) ? ':' . $parts['port'] : '';
    return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . $port;
  }

  private function configuredCallbackFor(Request $request): ?string {
    // On Hostinger shared hosting HTTPS can terminate at a proxy that Laravel
    // sees as plain HTTP. Match only the public host against explicit callbacks;
    // never infer or invent a redirect_uri from a request header.
    return google_callback_for_host(
      $this->googleCallbackUrls(),
      $request->getHost(),
      $request->getPort()
    );
  }

  public function googleStart(Request $request){
    $client = (string) config('services.google.client_id');
    $secret = (string) config('services.google.client_secret');
    $redirect = $this->configuredCallbackFor($request);
    if (!$client || !$secret) abort(503, 'Login Google belum dikonfigurasi. Periksa GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET.');
    if (!$redirect) {
      Log::warning('OAuth origin mismatch', [
        'request_host' => $request->getHost(),
        'allowed_origins' => array_map(fn($url) => $this->originForCallback($url), $this->googleCallbackUrls()),
      ]);
      abort(409, 'Alamat akses tidak cocok dengan GOOGLE_REDIRECT_URI. Jika menggunakan ngrok, daftarkan callback ngrok, isi GOOGLE_ADDITIONAL_REDIRECT_URIS, dan set TRUSTED_PROXIES=127.0.0.1,::1.');
    }
    $state = bin2hex(random_bytes(24));
    $nonce = bin2hex(random_bytes(24));
    $request->session()->put([
      'google_state' => $state,
      'google_nonce' => $nonce,
      'google_at' => time(),
      'google_callback' => $redirect,
    ]);
    $query = http_build_query([
      'client_id' => $client,
      'redirect_uri' => $redirect,
      'response_type' => 'code',
      'scope' => 'openid email profile',
      'state' => $state,
      'nonce' => $nonce,
      'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
    return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
  }

  public function googleCallback(Request $request){
    // Keep success AND failure on the callback's configured host (never APP_URL localhost).
    $configured = $this->googleCallbackUrls();
    $callback = (string) $request->session()->pull('google_callback', '');
    $selected = in_array($callback, $configured, true)
      ? $callback
      : ($this->configuredCallbackFor($request) ?? ($configured[0] ?? ''));
    $home = $selected ? $this->originForCallback($selected) . '/' : '/';
    $publicError = 'Login Google gagal. Silakan coba kembali.';
    try {
      $state = (string) $request->query('state', '');
      $expected = (string) $request->session()->pull('google_state', '');
      $nonce = (string) $request->session()->pull('google_nonce', '');
      $started = (int) $request->session()->pull('google_at', 0);
      if ($request->filled('error')) {
        $publicError = 'Login Google dibatalkan atau izin akses tidak diberikan.';
        throw new RuntimeException('OAuth authorization rejected: ' . (string) $request->query('error'));
      }
      if (!$callback || !in_array($callback, $configured, true) ||
          $this->configuredCallbackFor($request) !== $callback ||
          !$state || !$expected || !hash_equals($expected, $state) ||
          !$nonce || $started <= 0 || time() - $started > 600) {
        $publicError = 'Sesi login Google tidak cocok. Buka EduFight dan selesaikan login dari domain yang sama (localhost atau ngrok).';
        throw new RuntimeException('OAuth session/state/origin mismatch');
      }
      $code = (string) $request->query('code', '');
      if (!$code) throw new RuntimeException('Google authorization code missing');

      $token = Http::asForm()->connectTimeout(8)->timeout(20)->post('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => config('services.google.client_id'),
        'client_secret' => config('services.google.client_secret'),
        'redirect_uri' => $callback,
        'grant_type' => 'authorization_code',
      ]);
      if (!$token->successful() || !is_string($token->json('id_token'))) {
        $publicError = 'Google menolak pertukaran token. Periksa redirect URI dan konfigurasi OAuth.';
        throw new RuntimeException('Google token exchange rejected (HTTP ' . $token->status() . ')');
      }
      // Google tokeninfo verifies the ID-token signature remotely. For higher-volume
      // production, replace with local JWT/JWKS verification using a maintained library.
      $check = Http::connectTimeout(8)->timeout(15)->get('https://oauth2.googleapis.com/tokeninfo', [
        'id_token' => $token->json('id_token'),
      ]);
      $info = $check->json();
      if (!$check->successful() || !is_array($info)) {
        $publicError = 'Identitas Google belum berhasil diverifikasi. Coba beberapa saat lagi.';
        throw new RuntimeException('Google ID-token verification failed (HTTP ' . $check->status() . ')');
      }
      if (($info['aud'] ?? '') !== config('services.google.client_id') ||
          !in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true) ||
          !in_array($info['email_verified'] ?? false, [true, 'true'], true) ||
          ($info['nonce'] ?? '') !== $nonce ||
          (int) ($info['exp'] ?? 0) <= time()) {
        $publicError = 'Identitas akun Google tidak valid. Silakan login ulang.';
        throw new RuntimeException('Google ID-token claims mismatch');
      }
      $email = mb_strtolower((string) ($info['email'] ?? ''));
      $sub = (string) ($info['sub'] ?? '');
      if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$sub) throw new RuntimeException('Google profile lacks email/sub');
      $user = DB::transaction(function () use ($email, $sub, $info) {
        $bySub = User::where('google_sub', $sub)->lockForUpdate()->first();
        if ($bySub) {
          if ($bySub->email !== $email) throw new RuntimeException('Google account email changed.');
          return $bySub;
        }
        $byEmail = User::where('email', $email)->lockForUpdate()->first();
        if ($byEmail) {
          if ($byEmail->google_sub && $byEmail->google_sub !== $sub) throw new RuntimeException('Email linked to a different Google account.');
          $byEmail->google_sub = $sub;
          $byEmail->save();
          return $byEmail;
        }
        return User::create([
          'email' => $email,
          'google_sub' => $sub,
          'name' => mb_substr((string) ($info['name'] ?? strstr($email, '@', true)), 0, 80),
        ]);
      });
      Auth::login($user);
      $request->session()->regenerate();
      return redirect()->away($home);
    } catch (Throwable $e) {
      Log::warning('Google login gagal', [
        'error' => $e->getMessage(),
        'callback_host' => $request->getHost(),
        'callback_set' => (bool) $callback,
      ]);
      $separator = str_contains($home, '?') ? '&' : '?';
      return redirect()->away($home . $separator . 'auth_error=' . rawurlencode($publicError));
    }
  }
}
