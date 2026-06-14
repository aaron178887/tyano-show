<?php

namespace CMS\Model;

class SmartEmailingSubscriber {

    protected $url;
    protected $apikey;
    protected $groups;

    public function __construct($params)
    {
        $this->url = $params["url"];
        $this->username = $params["username"];
        $this->apiKey = $params["apiKey"];
        $this->groups = $params["groups"];
    }

    /**
     * @param string $type
     * @param string $email
     * @param string $name
     * @return void
     */
    public function send($type, $email, $name)
    {
        if(!isset($this->groups[$type])){
            return null;    
        }
        
        $groupId = $this->groups[$type];

        $data = [
            "settings" => ["update" => true], 
            "data" => [
                [
                    "emailaddress" => $email, 
                    "name" => $name,
                    "purposes" => [
                        [
                            "id" => 1, 
                            "valid_from" => date("Y-m-d H:i:s"),
                        ], 
                    ],
                    "contactlists" => [
                        [
                            "id" => $groupId,
                            "status" => "confirmed",
                        ]
                    ],
                ],
            ],
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $this->url);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));        
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
        curl_setopt($curl, CURLOPT_USERPWD, $this->username.':'.$this->apiKey);
        $output = curl_exec($curl);
        curl_close($curl);
        $json = json_decode($output, true);

    }

}
