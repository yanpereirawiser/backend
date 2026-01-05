<?php
ini_set("memory_limit", "-1");
set_time_limit(0);

use App\CodigosDisponiveis;
use Illuminate\Http\Request;

Route::get('/refreshTokenNgas', function (Request $request) {
    for ($i = 79700803; $i <= 99999999; $i++) {
        $str = str_pad($i, 8, "0", STR_PAD_LEFT);
        CodigosDisponiveis::create(['senha_aleatoria' => $str]);
    }
    return $i;

});
Route::get('/qtdDisps', function (Request $request) {

    $jsonFile = public_path() . "/codigos.json";
    $str = file_get_contents($jsonFile);
    $json = json_decode($str, true);
    return sizeOf($json);
});
Route::get('/health', function (Request $request) {

    Log::info("Health check OK");
    return "alive";
});


Route::get('login', function () {
    return response()->json('Nao Autorizado', 401);
})->name('login');
Route::get('/', function (Request $rq) {
    return response()->json("alive");
});
Route::get('/msgNgasT', 'NGasController@msgNGas');
Route::get('/pass', function () {
    return Hash::make('Wiser@2020');
});
Route::post('/msgNgas', 'NGasController@msgNGas');
Route::post('/msgBotZap', 'BotZapController@msgBotZap');
Route::post('/getChatMessages', 'NGasController@getChatMessages');
Route::post('/consultarCodigo', 'NGasController@consultarCodigo');
Route::get('/consultarSeq', 'NGasController@consultarSeq');
Route::post('/consumirCodigo', 'NGasController@consumirCodigo');
Route::post('/saml2/{uuid}/acs', 'SAMLController@acs')->name('saml.acs');
Route::get('/primeiroAcessoSso', 'SAMLController@primeiroAcessoSso')->name('primeiro_acesso');
Route::post('/confirmar_login', 'SAMLController@confirmar_login')->name('confirmar_login');
