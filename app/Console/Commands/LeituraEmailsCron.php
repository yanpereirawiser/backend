<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\WSR\Chat;
use PhpImap\Mailbox;
use App\WSR\Receiver;
use App\EmailReceivers;
use App\Http\Controllers\WcController;
use Illuminate\Http\Request;
// use PhpImap\Fixtures\Mailbox;
use App\Mail\WiserChannelEmail;

class LeituraEmailsCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'leituraEmails:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importação de E-mails baseado nos receivers cadastrados.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        try{

            $emails = EmailReceivers::where('ativo', 1)->get();

            foreach ($emails as $email) {
                //Gerar laço partindo da listagem de E-mail Receivers.
                $host = $email->host;
                $port = $email->port;
                $user = $email->username;
                $pass = $email->password;

                $hoststring = '{' . $host . ':' . $port . '/novalidate-cert}INBOX';
                $username   = $user;
                $password   = $pass;
                $attachdir  = '/var/www/api/public/anexos';

                $dtToSeek = (string)Date('Ymd');
                $mailbox = new Mailbox($hoststring, $username, $password, $attachdir, $serverEncoding = 'UTF-8');
                $mailsIds = $mailbox->searchMailbox('UNSEEN');
                if (!$mailsIds) exit('Mailbox is empty');

                rsort($mailsIds);

                array_splice($mailsIds, 15);

                foreach ($mailsIds as $num) {
                    $head = $mailbox->getMailHeader($num);
                    $markAsSeen = true;
                    // $markAsSeen = false;
                    $mail = $mailbox->getMail($num, $markAsSeen);
                    $pText = $mail->textPlain;

                    //Mapeamento de informações do E-mail.
                    $arr = explode("\r\n", $pText);
                    foreach ($arr as $ctr => $ar) {
                        $arr[$ctr] = trim($ar);
                        if (empty($arr[$ctr])) {
                            unset($arr[$ctr]);
                        }
                        if (isset($arr[$ctr])) {
                            $explodePoint = explode(":", $arr[$ctr]);
                            if (sizeOf($explodePoint) > 1) {
                                unset($arr[$ctr]);
                                $arr[$explodePoint[0]] = trim($explodePoint[1]);
                            } else {
                                unset($arr[$ctr]);
                            }
                        }
                    }

                    // dd($arr);
                    $bodyT = $mail->textPlain;

                    if ($head->senderName == "Mail Delivery System") {
                        continue;
                    }
                    $from = $head->fromAddress;
                    $atts = $mail->getAttachments();
                    $hasAtts = sizeOf($atts);
                    $dt = substr(implode(" ", explode("T", $head->date)), 0, 19);
                    $to = $user;
                    $subject = $mail->subject;
                    $msgAtts[$from] = [];
                    if ($hasAtts) {
                        foreach ($atts as $key => $val) {
                            $nameFile = time() . "_" . $val->name;
                            rename($val->filePath, $attachdir . $nameFile);
                            $data = [
                                'msg' => $nameFile,
                                'isAnexo' => 1
                            ];
                            array_push($msgAtts[$from], $data);
                        };
                    }
                    $eR = EmailReceivers::where('email', $to)->get();
                    // dd($arr['Email']);
                    if ($eR->count() > 0) {
                        $receiver = $eR->first()->receiver->pivot;
                    }
                    $nome_perfil = $from;
                    $data_msg = $dt;
                    $newReq = new Request();
                    $newReq->replace([
                        'receiver' => $receiver,
                        'msg' => $bodyT,
                        'contato' => $arr['Email'] ?? $nome_perfil,
                        'data_msg' => $data_msg,
                        'atts' => $msgAtts,
                        'atts_from' => $from
                    ]);
                    $wcc = new WcController;
                    $ret = $wcc->receiveMessage($newReq);
                }
                $this->info('Processo concluido. ' . count($mailsIds));
            }
            $this->info('Finalizando.. ');


        }catch(\Exception $e){
            $this->info('Algo deu errado.. '. $e->getMessage());
        }



    }
}
