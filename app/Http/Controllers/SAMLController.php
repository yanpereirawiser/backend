<?php

namespace App\Http\Controllers;

use App\Perfil;
use App\User;
use Exception;
use Slides\Saml2\Facades\Auth;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;

class SAMLController extends Controller
{
  public function acs(Request $request)
  {
    \Log::info('Iniciando ACS SSO', $request->all());
    $samlResponseEncoded = $request->input('SAMLResponse');
    $samlXml = base64_decode($samlResponseEncoded);
    \Log::info("[SAML XML]", ['xml' => $samlXml]);
    $xml = simplexml_load_string($samlXml);
    $array = json_decode(json_encode($xml), true);
    $response = $array;
    $attributes = $response['Assertion']['AttributeStatement']['Attribute'];
    $userData = [];
    foreach ($attributes as $attribute) {
      $name = $attribute['@attributes']['Name'];
      $value = is_array($attribute['AttributeValue'])
          ? $attribute['AttributeValue'][0]
          : $attribute['AttributeValue'];

      switch ($name) {
          case 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress':
          case 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name':
              $userData['email'] = $value;
              break;

          case 'http://schemas.microsoft.com/identity/claims/displayname':
              $userData['nome'] = $value;
              break;

          case 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname':
              $userData['firstname'] = $value;
              break;

          case 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname':
              $userData['lastname'] = $value;
              break;

          case 'http://schemas.microsoft.com/ws/2008/06/identity/claims/groups':
              $values = $attribute['AttributeValue'];
              if (!is_array($values)) {
                  $values = [$values];
              } elseif (array_keys($values) !== range(0, count($values) - 1)) {
                  // corrige caso os valores venham como array associativo (ex: ['@attributes' => ..., 0 => 'val1', 1 => 'val2'])
                  $values = array_values(array_filter($values, 'is_string'));
              }
              $userData['groups'] = $values;
              break;
      }
    }
    \Log::info('Dados SSO recebidos', $userData);
    if(!isset($userData['email']) || !isset($userData['nome']) || !isset($userData['groups'])) {
      \Log::error('Dados SSO inválidos', $userData);
      return response()->json(['error' => 'Dados SSO inválidos. Contate o suporte informando seu e-mail para mais informações'], 400);
    }
    if ($this->verificarUsuarioCriado($userData['email'])) {
      $user = User::where('email', $userData['email'])->first();
      $this->validarGrupoAtualUsuario($user,$userData['groups']);
      $token = JWTAuth::fromUser($user);
      $userData['token'] = $token;
      return $this->redirectUserToLogin($user);

    }else{
      // $request->session()->put('userData', $userData);
      return redirect()->route('primeiro_acesso', [
          'email' => $userData['email'],
          'nome_completo' => $userData['nome'],
          'groups' => $userData['groups']
      ]);
    }


  }

  private function validarGrupoAtualUsuario($user,$userData){
    $perfil_acesso = $userData;
    $perfil = Perfil::whereIn('id_grupo_sso', $perfil_acesso)->orderBy('id','asc')->get();
    if ($perfil->count() == 0) {
        \Log::error('Perfil de acesso não encontrado', ['perfil_acesso' => $perfil_acesso]);
        throw new Exception('Perfil de acesso não encontrado. Contate o suporte informando seu e-mail para mais informações');
    }
    if($user->id_perfil != $perfil->first()->id){
      $user->id_perfil = $perfil->first()->id;
      $user->save();
    }
  }

  private function verificarUsuarioCriado($email): bool
  {
      $user = User::where('email', $email)->first();
      if(empty($user)) {
          return false;
      }
      return true;
  }
  public function primeiroAcessoSso(Request $request)
  {
    try{
      $validated = $request->validate([
          'email' => 'required|email',
          'nome_completo' => 'required|string|max:255',
          'groups' => 'required|array|min:1'
      ]);

      $email = $validated['email'];
      $nome = $validated['nome_completo'];
      $perfil_acesso = $validated['groups'];

      return view('login-sso.primeiro-acesso', compact('email', 'perfil_acesso', 'nome'));
    }catch (\Exception $e) {
      \Log::error('Erro ao processar primeiro acesso SSO: ' . $e->getMessage());
      return response()->json(['error' => 'Não foi possível processar esta requisição. ' . $e->getMessage()], 403);
    }

  }

  public function confirmar_login(Request $request)
  {
    try {
      $validated = $request->validate([
          'email' => 'required|email',
          'nome' => 'required|string|max:255',
          'cpf' => 'required|string|max:20',
          'perfil_acesso' => 'required|array|min:1',
          'matricula' => 'required|string|max:20'
      ]);
      \Log::info('Confirmar Login SSO', $request->all());

      if (!$this->validarCpf($validated['cpf'])) {
          return redirect()->back()->withErrors(['cpf' => 'CPF inválido.']);
      }

      if (!$this->verificarUsuarioCriado($validated['email'])) {
        $this->cadastrarUsuarioSso($validated);
      }

      return $this->redirectUserToLogin($validated);

    } catch (\Exception $e) {
      \Log::error('Erro ao processar confirmação de login SSO: ' . $e->getMessage());
      return response()->json(['error' => 'Não foi possível processar esta requisição. ' . $e->getMessage()], 400);
    }
  }

  private function criptografarManual($data)
  {
      // Remove o prefixo 'base64:' se existir
      $appKey = env('APP_KEY');
      $rawKey = str_starts_with($appKey, 'base64:')
          ? base64_decode(substr($appKey, 7))
          : $appKey;

      // Gera chave final de 32 bytes (256 bits)
      $key = substr(hash('sha256', $rawKey, true), 0, 32);

      // Criptografa
      $iv = random_bytes(16);
      $json = is_array($data) ? json_encode($data) : $data;
      $encrypted = openssl_encrypt($json, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

      return base64_encode($iv . $encrypted);
  }

  private function cadastrarUsuarioSso($userData)
  {
      \Log::info('Tentativa de cadastro SSO', $userData);

      if(!isset($userData['perfil_acesso']) || !is_array($userData['perfil_acesso']) || empty($userData['perfil_acesso'])) {
          \Log::error('Perfil de acesso inválido', $userData);
          throw new Exception('Perfil de acesso inválido. Contate o suporte informando seu e-mail para mais informações');
      }

      $perfil_acesso = $userData['perfil_acesso'];
      $perfil = Perfil::whereIn('id_grupo_sso', $perfil_acesso)->orderBy('id','desc')->get();
      if ($perfil->count() == 0) {
          \Log::error('Perfil de acesso não encontrado', ['perfil_acesso' => $perfil_acesso]);
          throw new Exception('Perfil de acesso não encontrado. Contate o suporte informando seu e-mail para mais informações');
      }

      $user = User::create([
          'email' => $userData['email'],
          'name' => $userData['nome'],
          'cpf' => $userData['cpf'],
          'matricula' => $userData['matricula'],
          'id_perfil' => $perfil->first()->id,
          'password' => bcrypt('valegas@'.date('Y')),
      ]);
      $user->save();

      return $user;
  }

  private function redirectUserToLogin($validated){
      $user = User::where('email', $validated['email'])->first();
      $token = JWTAuth::fromUser($user);
      $user["token"] = $token;
      $userJson = json_encode($user);
      $userEncrypted = $this->criptografarManual($userJson);
      $urlFinal = env('SSO_REDIRECT_URL'). '?a1=' . urlencode($userEncrypted);
      return redirect()->to($urlFinal);
  }
  private function validarCpf($cpf)
  {
      $cpf = preg_replace('/[^0-9]/is', '', $cpf);

      if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) {
          return false;
      }

      for ($t = 9; $t < 11; $t++) {
          for ($d = 0, $c = 0; $c < $t; $c++) {
              $d += $cpf[$c] * (($t + 1) - $c);
          }
          $d = ((10 * $d) % 11) % 10;
          if ($cpf[$c] != $d) {
              return false;
          }
      }

      return true;
  }

}
