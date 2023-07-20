<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MoneyReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public $options;

    public function __construct($options)
    {
        $this->options = $options;
    }

    public function build()
    {
        return $this
                ->subject('Recieved money from '.env('APP_NAME'))
                ->markdown('mail.receive-money')
                ->with('options', $this->options);
    }
}
