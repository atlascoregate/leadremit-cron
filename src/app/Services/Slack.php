<?php

namespace App\Services;

use App\Trait\HttpTraits;

class Slack
{
    use HttpTraits;

    public function __construct(public string $channel, public array $message)
    {
    }


    public function run()
    {
        return $this->postApi($this->channel, $this->message)->body();
    }
}
