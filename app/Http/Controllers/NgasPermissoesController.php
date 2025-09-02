<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\PerfilModuloPermissao as Mod;

class NgasPermissoesController extends Controller
{
    use TraitController;

    protected $model;
    protected $relationships = [];

    // Menus do Frontend e suas permissões
    private $menuMap = [
        'dashboard'     => null,
        'usuarios'      => ['module' => 'gestao_usuarios', 'action' => 'ler'],
        'permissoes'    => ['module' => 'gestao_usuarios', 'action' => 'ler'],
        'detalhes_vale' => ['module' => 'financeiro', 'action' => 'ler'],
        'vale_gas_coligada' => [
            'module' => 'financeiro', 'action' => 'ler',
            'items'  => [
                'cobr_nd'      => ['module' => 'financeiro', 'action' => 'ler'],
                'cobr_recibo'  => ['module' => 'financeiro', 'action' => 'ler'],
                'lotes'        => ['module' => 'financeiro', 'action' => 'ler'],
                'relatorios'   => ['module' => 'financeiro', 'action' => 'ler'],
                'validacoes'   => ['module' => 'financeiro', 'action' => 'ler'],
            ],
        ],
        'vale_gas_social' => [
            'module' => 'financeiro', 'action' => 'ler',
            'items'  => [
                'cobr_notas_sociais' => ['module' => 'financeiro', 'action' => 'ler'],
                'cobr_recibo'        => ['module' => 'financeiro', 'action' => 'ler'],
                'lotes_sociais'      => ['module' => 'financeiro', 'action' => 'ler'],
                'relatorios'         => ['module' => 'financeiro', 'action' => 'ler'],
                'validacoes'         => ['module' => 'financeiro', 'action' => 'ler'],
            ],
        ],
        'vale_gas_funcionarios' => [
            'module' => 'importacao', 'action' => 'ler',
            'items'  => [
                'lotes'             => ['module' => 'importacao', 'action' => 'ler'],
                'importacao'        => ['module' => 'importacao', 'action' => 'criar'],
                'inclusoes_valid'   => ['module' => 'importacao', 'action' => 'ler'],
                'recibos'           => ['module' => 'financeiro', 'action' => 'ler'],
                'notas_debito'      => ['module' => 'financeiro', 'action' => 'ler'],
                'relatorios'        => ['module' => 'financeiro', 'action' => 'ler'],
            ],
        ],
        'revendas' => [
            'module' => 'financeiro', 'action' => 'ler',
            'items'  => [
                'listar' => ['module' => 'financeiro', 'action' => 'ler'],
            ],
        ],
    ];

    public function __construct(Mod $model)
    {
        $this->model = $model;
    }

    public function permissoesMenu(Request $request)
    {
      // dd(auth()->user());
        $perfilId = $request->user()->id_perfil ?? $request->integer('id_perfil');
        if (!$perfilId) {
            return response()->json(['error' => 'id_perfil ausente'], 422);
        }

        $perms = Mod::query()
            ->join('modulos as m', 'm.id', '=', 'perfil_modulo_permissao.id_modulo')
            ->where('perfil_modulo_permissao.id_perfil', $perfilId)
            ->get(['m.nome_modulo', 'perfil_modulo_permissao.pode_criar', 'perfil_modulo_permissao.pode_ler', 'perfil_modulo_permissao.pode_atualizar', 'perfil_modulo_permissao.pode_deletar'])
            ->groupBy('nome_modulo')
            ->map(function ($rows) {
                $agg = ['criar'=>0,'ler'=>0,'atualizar'=>0,'deletar'=>0];
                foreach ($rows as $r) {
                    $agg['criar']     |= (int)$r->pode_criar;
                    $agg['ler']       |= (int)$r->pode_ler;
                    $agg['atualizar'] |= (int)$r->pode_atualizar;
                    $agg['deletar']   |= (int)$r->pode_deletar;
                }
                return $agg;
            });

        $has = function (string $module, string $action) use ($perms): bool {
          if (!isset($perms[$module])) {
              return false;
          }

          $p = $perms[$module];

          switch ($action) {
              case 'criar':     return (bool)($p['criar']     ?? 0);
              case 'ler':       return (bool)($p['ler']       ?? 0);
              case 'atualizar': return (bool)($p['atualizar'] ?? 0);
              case 'deletar':   return (bool)($p['deletar']   ?? 0);
              default:          return (bool)($p['ler']       ?? 0);
          }
        };

        $menu = [];
        foreach ($this->menuMap as $key => $rule) {
            if ($rule === null) {
                $menu[$key] = ['visible' => true];
                continue;
            }
            $visible = $has($rule['module'], $rule['action']);
            $item = [
                'visible' => $visible,
                'actions' => $perms[$rule['module']] ?? ['criar'=>0,'ler'=>0,'atualizar'=>0,'deletar'=>0],
            ];

            if (!empty($rule['items'])) {
                $sub = [];
                foreach ($rule['items'] as $subKey => $subRule) {
                    $sub[$subKey] = [
                        'visible' => $visible && $has($subRule['module'], $subRule['action']),
                        'actions' => $perms[$subRule['module']] ?? ['criar'=>0,'ler'=>0,'atualizar'=>0,'deletar'=>0],
                    ];
                }
                $item['items'] = $sub;
            }

            $menu[$key] = $item;
        }

        return response()->json([
            'perfil_id' => $perfilId,
            'menu'      => $menu,
        ]);
    }
}
