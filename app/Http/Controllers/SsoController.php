<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Employees sign in with their SSO Raycorp account (OpenID Connect, authorization code + PKCE). The email SSO returns
 * must be in the HR employee list; the first sign-in makes the RayAcademy account and opens every employee assessment.
 * Pattern from "Dokumentasi SSO OIDC Raycorp Developer", with the kid check moved before the signature check and the
 * nonce checked, as its section 14 advises.
 */
class SsoController extends Controller
{
    public function page()
    {
        return view('auth.employee-sso', ['ready' => filled(config('services.ssoraycorp.client_id'))]);
    }

    public function redirect(Request $request)
    {
        $config = $this->config();
        $verifier = Str::random(80);
        $state = Str::random(40);
        $nonce = Str::random(40);
        $request->session()->put(['sso_state' => $state, 'sso_nonce' => $nonce, 'sso_pkce_verifier' => $verifier]);

        return redirect()->away($config['issuer'].'/oauth/authorize?'.http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]));
    }

    public function callback(Request $request)
    {
        $config = $this->config();
        $fail = fn (string $message) => redirect()->route('employee.sso')->withErrors(['sso' => $message]);

        if ($request->query('error')) {
            return $fail('Masuk lewat SSO dibatalkan atau gagal. Silakan coba lagi.');
        }
        $state = (string) $request->query('state');
        $verifier = $request->session()->pull('sso_pkce_verifier');
        $nonce = $request->session()->pull('sso_nonce');
        if ($state === '' || ! hash_equals((string) $request->session()->pull('sso_state'), $state)) {
            return $fail('Sesi masuk sudah kedaluwarsa. Tekan tombol masuk sekali lagi.');
        }

        $token = Http::asForm()->timeout(8)
            ->withBasicAuth($config['client_id'], (string) $config['client_secret'])
            ->post($config['issuer'].'/oauth/token', [
                'grant_type' => 'authorization_code',
                'code' => $request->query('code'),
                'redirect_uri' => $config['redirect_uri'],
                'code_verifier' => $verifier,
            ]);
        if ($token->failed() || ! $token->json('access_token')) {
            Log::warning('SSO token gagal', ['status' => $token->status(), 'kolom' => array_keys((array) $token->json())]);

            return $fail('SSO tidak bisa dihubungi. Coba lagi beberapa saat.');
        }
        // The access token came straight from the SSO over TLS with our secret and PKCE, so userinfo is trustworthy on its
        // own; an id_token that is sent must still be genuine.
        $claims = [];
        if (filled($token->json('id_token')) && ! $claims = $this->idTokenClaims((string) $token->json('id_token'), $config, (string) $nonce)) {
            return $fail('Tanda masuk dari SSO tidak sah. Coba lagi.');
        }

        $profile = Http::withToken($token->json('access_token'))->timeout(8)->get($config['issuer'].'/oauth/userinfo');
        $email = strtolower(trim((string) $profile->json('email')));
        if ($profile->failed() || $email === '') {
            return $fail('Profil dari SSO tidak bisa dibaca. Coba lagi.');
        }
        if (! $claims) {
            // Names only, never values: shows what this SSO actually sends without logging anyone's data.
            Log::info('SSO tanpa id_token, memakai userinfo', ['kolom token' => array_keys((array) $token->json()), 'kolom userinfo' => array_keys((array) $profile->json())]);
        }
        // OIDC: the profile must belong to the person the id_token names.
        if (isset($claims['sub'], $profile['sub']) && (string) $claims['sub'] !== (string) $profile['sub']) {
            Log::warning('SSO ditolak: sub profil berbeda dengan id_token');

            return $fail('Tanda masuk dari SSO tidak sah. Coba lagi.');
        }

        // An employee already linked to the account this SSO email belongs to wins, even when the HR row carries a
        // different email; otherwise fall back to the HR row by email (the first-sign-in claim path below).
        $employee = User::where('email', $email)->first()?->employee ?? Employee::where('email', $email)->first();
        if (! $employee) {
            return $fail("Email {$email} belum ada di data karyawan RayAcademy. Minta HR menambahkan email ini, lalu coba lagi.");
        }

        $user = DB::transaction(function () use ($employee, $email) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->first();
            if ($employee->user_id && ($user = User::find($employee->user_id))) {
                // A linked staff account opens only for its own email, so a wrong or planted link in Data Karyawan never
                // hands someone else's admin access to whoever owns the HR email. A plain participant account may differ.
                return strcasecmp((string) $user->email, $email) === 0 || $user->getRoleNames()->diff(['student'])->isEmpty() ? $user : null;
            }

            $user = User::where('email', $email)->first();
            if ($user && $user->getRoleNames()->diff(['student'])->isEmpty()) {
                // Anyone could have signed up with this office email before; from now on only SSO opens this account.
                $user->forceFill(['password' => Hash::make(Str::random(40)), 'remember_token' => Str::random(60)]);
            }
            if (! $user) {
                $username = $employee->code;
                for ($i = 2; User::where('username', $username)->exists(); $i++) {
                    $username = 'k'.$employee->code.($i > 2 ? $i : '');
                }
                // The employee ID is the username; SSO users never type a password, so theirs is random.
                $user = User::create([
                    'name' => $employee->name,
                    'username' => $username,
                    'email' => $email,
                    'password' => Hash::make(Str::random(40)),
                    'job_title' => $employee->division,
                    'origin_type' => 'karyawan',
                ]);
                $user->assignRole('student');
            }
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $employee->update(['user_id' => $user->id, 'claimed_at' => now()]);
            Employee::enroll([$user->id]);

            return $user;
        });
        if (! $user) {
            Log::warning('SSO ditolak: data karyawan tersambung ke akun staf dengan email lain', ['employee_id' => $employee->id]);

            return $fail('Data karyawan untuk email ini tersambung ke akun staf yang emailnya berbeda. Minta admin mengecek sambungannya di Data Karyawan.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    private function config(): array
    {
        $config = config('services.ssoraycorp');
        abort_unless(filled($config['client_id']), 404);

        return ['issuer' => rtrim($config['issuer'], '/')] + $config;
    }

    /** Checks iss, aud, exp and nonce, then the RS256 signature against the issuer's key with the token's kid. */
    /** The id_token's claims when it is genuine and made for this sign-in, otherwise null. */
    private function idTokenClaims(string $idToken, array $config, string $nonce): ?array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            Log::warning('SSO id_token ditolak', ['alasan' => 'bentuk token', 'bagian' => count($parts)]);

            return null;
        }
        [$head, $body, $sig] = $parts;
        $header = json_decode($this->b64($head), true) ?: [];
        $claims = json_decode($this->b64($body), true) ?: [];
        $aud = (array) ($claims['aud'] ?? []);

        // Raycorp SSO doesn't list nonce among its claims; when it is left out, state and PKCE still tie the code to this sign-in.
        $problem = match (true) {
            ($claims['iss'] ?? null) !== $config['issuer'] => 'iss',
            ! in_array($config['client_id'], $aud, true) => 'aud',
            ($claims['exp'] ?? 0) < time() => 'exp',
            isset($claims['nonce']) && ($nonce === '' || ! hash_equals($nonce, (string) $claims['nonce'])) => 'nonce',
            default => null,
        };
        if ($problem) {
            Log::warning('SSO id_token ditolak', ['alasan' => $problem, 'klaim' => array_keys($claims)]);

            return null;
        }

        // The keys rarely change, and 200 employees signing in at once should not each fetch them.
        $keys = Cache::remember('sso_jwks', 3600, fn () => Http::timeout(8)->get($config['issuer'].'/oauth/jwks')->json('keys', []));
        foreach ($keys as $jwk) {
            if (($jwk['kty'] ?? null) !== 'RSA' || ! isset($jwk['n'], $jwk['e']) || (isset($header['kid'], $jwk['kid']) && $jwk['kid'] !== $header['kid'])) {
                continue;
            }
            $key = openssl_pkey_get_public($this->pem($jwk['n'], $jwk['e']));

            if ($key && openssl_verify("$head.$body", $this->b64($sig), $key, OPENSSL_ALGO_SHA256) === 1) {
                return $claims;
            }
            Log::warning('SSO id_token ditolak', ['alasan' => 'tanda tangan']);

            return null;
        }
        Log::warning('SSO id_token ditolak', ['alasan' => 'kunci tidak ditemukan', 'jumlah_kunci' => count($keys)]);

        return null;
    }

    /** RSA modulus and exponent from a JWK, wrapped as a PEM public key (SubjectPublicKeyInfo). */
    private function pem(string $n, string $e): string
    {
        $int = function (string $bytes) {
            if ($bytes !== '' && (ord($bytes[0]) & 0x80)) {
                $bytes = "\x00".$bytes;
            }

            return "\x02".$this->len(strlen($bytes)).$bytes;
        };
        $rsa = $int($this->b64($n)).$int($this->b64($e));
        $rsa = "\x30".$this->len(strlen($rsa)).$rsa;
        $bits = "\x03".$this->len(strlen($rsa) + 1)."\x00".$rsa;
        $alg = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki = "\x30".$this->len(strlen($alg) + strlen($bits)).$alg.$bits;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function len(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        $bytes = '';
        while ($length > 0) {
            $bytes = chr($length & 0xFF).$bytes;
            $length >>= 8;
        }

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function b64(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
