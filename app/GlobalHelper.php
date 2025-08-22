<?php

namespace App;

use Carbon\Carbon;
use DateInterval;
use DateTime;
use Illuminate\Database\Eloquent\Model;

class GlobalHelper extends Model
{
  public static function proximoDiaUtil($dia = '')
  {
    $hoje = Carbon::createFromFormat('Y-m-d', $dia);
    $proximaDataUtil = null;
    $dia = $hoje->dayOfWeek;
    $proximaDataUtil = $hoje;
    if ($dia == 0) {
      $proximaDataUtil = $hoje->addDay(1);
    }
    if ($dia == 6) {
      $proximaDataUtil = $hoje->addDay(2);
    }
    return $proximaDataUtil->format("Y-m-d");
  }

  public static function validateDate($date, $format = 'Y-m-d H:i:s')
  {
    try {
      $d = DateTime::createFromFormat($format, $date);
      return $d && $d->format($format) == $date;
    } catch (Exception $e) {
      return false;
    }
  }
  public static function formataValorReal($valor)
  {
    return number_format($valor, 2, ',', '');
  }

  public static function geraSenhaNgas($int = '')
  {
    if (empty($int)) {
      $int = rand(1000, 99999999);
    }
    $cd = CodigosDisponiveis::where('status', 1)->where('id', $int)->first();
    if (empty($cd->senha_aleatoria)) {
      $cd = CodigosDisponiveis::where('status', 1)->first();
    }
    $senha = $cd->senha_aleatoria;
    $cd->status = 0;
    $cd->save();
    return $senha;
  }

  public static function enviarAnexoTelegram($contato, $url, $capition)
  {
    $curl = curl_init();

    $params = [
      'chat_id' => $contato,
      'document' => $url,
      'caption' => $capition,
    ];

    curl_setopt_array($curl, [
      CURLOPT_URL => 'https://api.telegram.org/bot1007734800:AAEp1aedh2DeQ4494pxsZqDVbZI3M1HLi14/sendDocument?chat_id=' . $contato,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => [
        'Content-Type: application/x-www-form-urlencoded'
      ],
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS =>  http_build_query($params)
    ]);


    $data = curl_exec($curl);
    curl_close($curl);
    return $data;
  }


  public static function seekIntention($msg)
  {
    $atenas = new Atenas;
    $ret = $atenas->getIntent($msg);
    if (!empty($ret['entities']['intent'])) {
      foreach ($ret['entities']['intent'] as $intent) {
        $arr_ret[$atenas->intencaoGetInt($intent['value'])] = $intent['value'];
      }
    } else {
      $arr_ret[-1] = false;
    }
    return $arr_ret;
  }

  public static function validaEmail($email)
  {
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return true;
    } else {
      return false;
    }
  }

  public static function sendAnexoEmail($to)
  {
    return \Mail::send('welcome', [], function ($message) use ($to) {
      $message->to($to)
        ->subject('Wiser Tecnologia - Boleto')
        ->attach('boleto_1.pdf');
    });
  }

  public static function validadorCpfCnpj($cpfCnpj)
  {
    function valida_cpf($cpf = false)
    {
      $cpf = preg_replace('/[^0-9]/is', '', $cpf);

      if (strlen($cpf) != 11) {
        return false;
      }
      if (preg_match('/(\d)\1{10}/', $cpf)) {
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

    function valida_cnpj($cnpj)
    {
      if (empty($cnpj)) {
        return false;
      }

      $cnpj = preg_replace("/[^0-9]/", "", $cnpj);
      $cnpj = str_pad($cnpj, 14, '0', STR_PAD_LEFT);

      if (strlen($cnpj) != 14) {
        return false;
      } else if (
        $cnpj == '00000000000000' ||
        $cnpj == '11111111111111' ||
        $cnpj == '22222222222222' ||
        $cnpj == '33333333333333' ||
        $cnpj == '44444444444444' ||
        $cnpj == '55555555555555' ||
        $cnpj == '66666666666666' ||
        $cnpj == '77777777777777' ||
        $cnpj == '88888888888888' ||
        $cnpj == '99999999999999'
      ) {
        return false;
      } else {
        return true;

        $j = 5;
        $k = 6;
        $soma1 = "";
        $soma2 = "";

        for ($i = 0; $i < 13; $i++) {

          $j = $j == 1 ? 9 : $j;
          $k = $k == 1 ? 9 : $k;

          $soma2 += ($cnpj[$i] * $k);

          if ($i < 12) {
            $soma1 += ($cnpj[$i] * $j);
          }

          $k--;
          $j--;
        }

        $digito1 = $soma1 % 11 < 2 ? 0 : 11 - $soma1 % 11;
        $digito2 = $soma2 % 11 < 2 ? 0 : 11 - $soma2 % 11;

        return (($cnpj[12] == $digito1) and ($cnpj[13] == $digito2));
      }
    }

    $cpfCnpj = preg_replace('/\D/', '', $cpfCnpj);
    if (strlen($cpfCnpj) == 14) {
      return valida_cnpj($cpfCnpj);
    }

    if (strlen($cpfCnpj) == 11) {
      return valida_cpf($cpfCnpj);
    } else {
      return false;
    }
  }

  public static function botRestart($chat)
  {
    $chat->fase_bot = 1;
    return $chat->save();
  }

  public static function converteData(String $data)
  {
    $parc = explode('T', $data);
    $date = $parc[0];
    $time = explode('.', $parc[1])[0];
    return Carbon::createFromFormat("Y-m-d H:i:s", $date . " " . $time);
  }

  public static function verificaValorDataValida($data_teste)
  {
    $data = DateTime::createFromFormat('d/m/Y', $data_teste);
    if (!empty($data)) {
      if ($data->format('d/m/Y') == $data_teste) {
        return true;
      }
    }
    $data = DateTime::createFromFormat('Y-m-d H:i:s', $data_teste);
    if (!empty($data)) {
      if ($data->format('Y-m-d H:i:s') == $data_teste) {
        return true;
      }
    }
    return false;
  }
}
