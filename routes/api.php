<?php

use App\GlobalHelper;
use Illuminate\Support\Facades\Route;

// Rota para lidar com requisições preflight OPTIONS
Route::options('{any}', function () {
    return response('', 200)
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, X-Requested-With, Application, X-CSRF-TOKEN, X-XSRF-TOKEN')
        ->header('Access-Control-Allow-Credentials', 'true')
        ->header('Access-Control-Max-Age', '86400');
})->where('any', '.*');

Route::get('testeDiaUtil',function(){
  return GlobalHelper::proximoDiaUtil('2022-11-12');
});


Route::middleware('cors')->prefix('wc')->group(function () {
    Route::prefix('gestor')->group(function(){
        Route::post('login','WcAuthController@loginGestor');
        Route::post('novoGestor','GestorWcController@novoGestor');
        Route::post('listarAtendimentos','GestorWcController@listarAtendimentos');
        Route::post('listarUsuarios','GestorWcController@listarUsuarios');
    });
    Route::prefix('auth')->group(function(){
        Route::post('login','WcAuthController@login');
        Route::post('novoOperador','WcAuthController@novoOperador');
    });

    Route::post('getMessages/{id_chat}','WcController@getMessages');
    Route::post('updateStatusOperador','WcController@updateStatusOperador');
    Route::post('getChatsByUser/{idUser}','WcController@getChatsByUser');
    Route::post('getWebChat','WcController@getWebChat');
    Route::get('getSituacoes','WcController@getSituacoes');
    Route::post('getChat/{idChat}','WcController@getChat');
    Route::post('updateSituacaoChat/{idChat}','WcController@updateSituacaoChat');
    Route::post('sendMessage','WcController@sendMessage');
    Route::post('receiveMessage','WcController@receiveMessage');
    Route::post('logWebChat','WcController@logWebChat');
    Route::post('updateChat','WcController@updateChat');
    Route::post('getStartFilters','WcController@getStartFilters');
});

Route::middleware('cors')->prefix('auth')->group(function () {
    // Registration Routes...
    Route::post('registro', 'AuthController@register');

    // JWT Routes
    Route::post('login', 'AuthController@login');
    Route::post('logout', 'AuthController@logout');
    Route::post('refresh', 'AuthController@refresh');
    Route::middleware('auth.jwt')->post('me', 'AuthController@me');
});

Route::middleware(['cors'])->prefix('v1')->group(function () {

  Route::post('/redefinirSenha', 'NGasController@redefinirSenha');
  Route::post('/setarNovaSenha', 'NGasController@setarNovaSenha');
  Route::resource('/perfil', 'PerfilController');
  Route::get('/perfilFilter', 'PerfilController@filter');
  Route::resource('/modulo', 'ModuloController');
  Route::resource('/lote', 'NgLoteController');
  Route::get('/filter', 'NgLoteController@filterLote');
  Route::resource('/perfilPermissoes', 'PerfilModuloPermissaoController');
  Route::get('/downloadNgasLote', 'NGasController@downloadNgasLote');
  Route::post('/consultaTipoBaixaVales', 'NGasController@consultaTipoBaixaVales');
});



Route::middleware(['expiration_detected_token', 'auth:api', 'cors'])->prefix('v1')->group(function () {
   Route::get('/validacaoCarga','NGasController@validacaoCargaImportacao');
  Route::resource('/empresa', 'NGasEmpresasController');
  Route::resource('/fornecedor', 'FornecedorController');
  Route::get('/fornecedorFilter', 'FornecedorController@filter');
  Route::resource('/usuario', 'UsuarioController');
  Route::resource('/notaDebito', 'NotaDeDebitoController');
  Route::resource('/notaDebitoFuncionario', 'NotaDeDebitoFuncionarioController');
  Route::resource('/cargaImportacao', 'CargaImportacaoController');
  Route::resource('/cargaValores', 'CargaValoresController');
  Route::resource('/acompanhamentoImportacao', 'AcompanhamentoCargaController');
  Route::resource('/notaCredito', 'NotaDeCreditoController');
  Route::resource('/recibo', 'ReciboController');
  Route::resource('/filiais', 'FiliaisController');
  Route::get('/get-filiais', 'FiliaisController@getFiliais');
  Route::resource('/tiposVale', 'TiposValeController');
  Route::resource('/statusLote', 'StatusLoteController');
  Route::resource('/notasDebitoFuncionario', 'NotaDebitoFuncionariosController');
  Route::resource('/titulosSociais', 'TitulosSociaisController');
  Route::resource('/notasSociais', 'NotasSociaisController');
  Route::resource('/notasFiscaisGoverno', 'NotasFiscaisGovernoController');
  Route::resource('/recibosFornecedorSocial', 'RecibosFornecedorSocialController');
  Route::resource('/recibosFornecedorFuncionarios', 'RecibosFornecedorFuncionariosController');
  Route::post('/csvLote', 'NGasController@csvLote');
  Route::post('/emitirNotaDebitoFuncionarios','NGasController@emitirNotaDebitoFuncionarios');
  Route::post('/atualizarNotaFiscal/{id}','NGasController@atualizarNotaFiscal');

  Route::put('/atualizarRecibo/{id}','RecibosFornecedorSocialController@update');
  Route::delete('/recibo/destroy/{id}','RecibosFornecedorSocialController@destroy');
  Route::delete('/deletarReciboFuncionario/{id}','RecibosFornecedorFuncionariosController@destroy');

  Route::get('/getById/{id}', 'NGasController@getById');

  Route::post('/novaCarga','NGasController@novaCarga');
  Route::post('/validacaoCarga','NGasController@validacaoCarga');
  Route::post('/downloadLayout','NGasController@downloadZipLayout');
  Route::post('/editarPerfil', 'NGasController@editarPerfil');
  Route::post('/novoLote', 'NGasController@novoLote');
  Route::post('/novaNotaDebito', 'NGasController@novaNotaDebito');
  Route::post('/fixTitulosCreditoFuncionariosNaoEncontrado', 'CorrecoesController@fixTitulosCreditoFuncionariosNaoEncontrado');
  // Route::post('/novaNotaCredito', 'NGasController@novaNotaCredito');
  // Route::post('/novoTituloCredito', 'NGasController@novoTituloCredito');
  Route::post('/lancarEbsNota', 'NGasController@lancarEbsNota');
  Route::post('/lancarEbsNotaFuncionario', 'NGasController@lancarEbsNotaFuncionario');
  Route::post('/lancarEbsLote', 'NGasController@lancarEbsLote');
  Route::post('/lancarEbsNotaSocial', 'NGasController@lancarEbsNotaSocial');
  Route::post('/lancarReciboFornecedorSocial', 'NGasController@lancarReciboFornecedorSocial');
  Route::post('/novoReciboSocial', 'NGasController@novoReciboSocial');
  Route::get('/getDadosReciboColigada', 'NGasController@getDadosReciboColigada');
  Route::get('/getDadosReciboFuncionario', 'NGasController@getDadosReciboFuncionario');
  Route::post('/preValidacaoValeGas', 'NGasController@preValidacaoValeGas');
  Route::post('/validaValeSocialNg','NGasController@validaValeSocialV2');
  Route::post('/validaValeFuncionariosNg','NGasController@validaValeFuncionarioV2');

  Route::get('/permissoesMenu', 'NGasPermissoesController@permissoesMenu');
  Route::post('/excluirReciboFuncionario', 'NGasController@excluirReciboFuncionario');
  Route::post('/excluirReciboSocial', 'NGasController@excluirReciboSocial');
});



Route::middleware(['expiration_detected_token', 'auth:api','cors'])->group(function () {
    Route::post('/msgNgas','NGasController@msgNGas');
    Route::post('rcivMsg', 'MsgController@rcivMsg');
    Route::post('/getChatMessages','NGasController@getChatMessages');
    Route::post('/consultarCodigo','NGasController@consultarCodigo');
    Route::post('/consultarSeq','NGasController@consultarSeq');
    Route::post('/consumirCodigo','NGasController@consumirCodigo');
    Route::post('/consumirSeq','NGasController@consumirSeq');
    Route::post('/consultarCnpj','NGasController@consultarCnpj');
    Route::post('/validaValeColigada','NGasController@validaValeColigada');
    Route::post('/validaValeFuncionario','NGasController@validaValeFuncionario');
    Route::post('/lancarCreditoRecibo','NGasController@lancarCreditoRecibo');
    Route::get('/contabilidadeNotas','NGasController@contabilidadeNotas');
    Route::get('/contabilidadeNotasFuncionario','NGasController@contabilidadeNotasFuncionario');
    Route::get('/visaoRecibo','NGasController@visaoRecibo');
    Route::get('/detalhesVale','NGasController@detalhesVale');


    //social
    Route::post('/validaValeSocial','NGasController@validaValeSocial');
    Route::post('/lancarCreditoReciboSocial','NGasController@lancarCreditoReciboSocial');
    Route::post('/correcaoCreditoReciboSocial','NGasController@correcaoCreditoReciboSocial');
    Route::post('/lancarNotaFiscalGoverno','NGasController@lancarNotaFiscalGoverno');
    Route::get('/contabilidadeNotasSociais','NGasController@contabilidadeNotasSociais');
    Route::get('/visaoReciboSocial','NGasController@visaoReciboSocial');
    Route::get('/social/anos','RecibosFornecedorSocialController@getAnos');
    Route::get('/visaoReciboFuncionario','NGasController@visaoReciboFuncionario');
    Route::get('/getNotaFiscalGoverno','NGasController@getNotaFiscalGoverno');

    Route::get('/funcionarios/anos','RecibosFornecedorFuncionariosController@getAnos');
    // Route::get('/lancarNotaFiscalGoverno','NGasController@lancarNotaFiscalGoverno');

    Route::group(['prefix' => 'relatorios'], function () {
      Route::get('/contabilidadeSocialV2','NGasRelatorioController@contabilidadeSocialV2');
      Route::get('/loteGasSintetico','NGasRelatorioController@loteGasSintetico');
      Route::get('/loteGasAnalitico','NGasRelatorioController@loteGasAnalitico');
      Route::get('/cobrancaFinanceiroSintetico','NGasRelatorioController@cobrancaFinanceiroSintetico');
      Route::get('/cobrancaFinanceiroAnalitico','NGasRelatorioController@cobrancaFinanceiroAnalitico');
      Route::get('/contabilidadeSintetico','NGasRelatorioController@contabilidadeSintetico');
      Route::get('/contabilidadeDetalhesSaldo','NGasRelatorioController@contabilidadeDetalhesSaldo');
      Route::get('/contabilidadeSaldo','NGasRelatorioController@contabilidadeSaldo');

      Route::get('/contabilidadeSocial','NGasRelatorioController@contabilidadeSocial');
      Route::get('/cobrancaSocial','NGasRelatorioController@cobrancaSocial');


      Route::get('/cobrancaFinanceiroFuncionarios','NGasRelatorioController@cobrancaFinanceiroFuncionarios');
      Route::get('/contabilidadeRecebidosFuncionarios','NGasRelatorioController@contabilidadeRecebidosFuncionarios');
      Route::get('/contabilidadeEmitidosFuncionarios','NGasRelatorioController@contabilidadeEmitidosFuncionarios');
    });
});

Route::middleware('cors')->post('incoming-webhook', 'CallbackController@cbkWts');
Route::middleware('cors')->post('cbkWts', 'CallbackController@cbkWts');

Route::middleware('cors')->get('chartIzzi', 'ChartController@chartIzzi');
Route::middleware('cors')->get('dashboard', 'ChartController@dashboard123');

Route::post('getIntentByText', "WitController@gIBT");

Route::post('twilioWhatsapp', "CallbackController@twilioWhatsapp");

Route::post('getMessagesFromApp', "CallbackController@getMessagesFromApp");

Route::post('webhookTelegram', "WebhookController@telegram");
Route::post('webhookWhatsapp', "WebhookController@whatsapp");

Route::apiResource('companies', 'CompanyController');

Route::get('/contablilidadeSocialV2','NGasRelatorioController@contablilidadeSocialV2');

Route::get('/cobrancaSocial','NGasRelatorioController@cobrancaSocial');

Route::get('/cobrancaFinanceiroFuncionarios','NGasRelatorioController@cobrancaFinanceiroFuncionarios');
Route::get('/contabilidadeEmitidosFuncionarios','NGasRelatorioController@contabilidadeEmitidosFuncionarios');

// Dashboard Lotes API
Route::get('/dashboard/lotes-funcionarios', 'DashboardController@getLotesFuncionarios');
Route::get('/dashboard/lotes-social', 'DashboardController@getLotesSocial');
Route::get('/dashboard/estatisticas', 'DashboardController@getEstatisticas');
Route::get('/dashboard/status-vale', 'DashboardController@getStatusVales');
