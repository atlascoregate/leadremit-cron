<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class NotifySlackService
{
    protected $message;
    protected $chanel;

    public function __construct(string $message, string $chanel)
    {
        $this->message = $message;
        $this->chanel = $chanel;
    }

    /**
     * @return string
     * @throws GuzzleException
     */
    public function notify(): string
    {
        $webhook_data = [
            "blocks" => [
                [
                    "type" => "header",
                    "text" => [
                        "type" => "plain_text",
                        "text" => $this->chanel . " Error",
                        "emoji" => true
                    ]
                ],
                [
                    "type" => "section",
                    "text" => [
                        "type" => "mrkdwn",
                        "text" => $this->chanel . " Error Ouccured on *" . config('app.env') . "*". " :\n *" . $this->message . "*"
                    ]
                ]
            ]
        ];

        $client = new Client();

        $request = $client->post(
            env('SLACK_NOTIFICATION_URL'),
            [
                'json' => $webhook_data
            ]
        );

        return $request->getBody()->getContents();
    }
}
