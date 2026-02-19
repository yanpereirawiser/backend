<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\LoginLog;
use ErrorException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\User;

class AuthController extends Controller
{
    public function __construct()
    {
        // $this->middleware('auth:api', ['except' => ['login']]);
    }

    /**
     * Get a JWT token via given credentials.
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
    //    dd($request->all());

       $credentials = request()->validate([
           'email' => 'required|email',
           'password' => 'required|string',
       ]);
       $creds = $request->only('email', 'password');

      //  $user = User::where('email',$request->email)->get()->first();
      //   try{
      //     // dd($creds);
      //     $token = auth()->attempt($creds);
      //     dd($token);

      //   }catch(Exception $e){
      //     return response()->json([
      //           'errors' => [
      //               'email' => [__('auth.failed')]
      //           ]
      //       ], 401);
      //   }

        if (!$token = auth()->attempt($creds)) {
            return response()->json([
                'errors' => [
                    'email' => [__('auth.failed')]
                ]
            ], 401);
        }
        $user = User::whereEmail($request->email)->first();
        LoginLog::createLogAutheticantion('success', $user);

        return $this->respondWithToken($token);
    }

    protected function respondWithToken($token)
    {
        return response()->json(
            [
                'status'        => 'success',
                'Authorization' => $token,
                'token_type'    => 'bearer',
                'expires_in'    => auth()->factory()->getTTL() * 60,
            ]
        );
    }

    public function register(Request $request)
    {

        // dd('qui');
        $user           = new User;
        $user->email    = $request->email;
        $user->name     = $request->name;
        $user->cpf      = $request->cpf;
        $user->id_perfil      = $request->perfil;
        $user->matricula      = $request->matricula;
        $user->password = bcrypt($request->password);
        $user->save();

        return response(
            [
                'status' => 'success',
                'data'   => $user,
            ],
            200
        );
    }

    /**
     * Log the user out (Invalidate the token)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $user = User::whereEmail($request->email)->first();
        LoginLog::createLogAutheticantion('logout', $user);
        auth()->logout();
        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Refresh a token.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function refresh()
    {
        return $this->respondWithToken(auth()->refresh());
    }

    /**
     * Get the authenticated User
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me()
    {
        Log::info('Headers:', request()->headers->all());
        if (!auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return new UserResource(auth()->user());
    }
}
