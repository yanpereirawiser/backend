<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class WiserChannelEmail extends Mailable
{
    use Queueable, SerializesModels;

    protected $body = "";

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($body)
    {
        $this->body = $body;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $data = [
            'body' => $this->body
        ];
        return $this->view('email.wiserchannelpadrao')
        ->with($data);
    }
}
