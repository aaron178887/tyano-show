<?php

namespace CMS\Model;

class MailLiteSubscriber {

    protected $url;
    protected $apikey;
    protected $groups;

    public function __construct($params)
    {
        $this->url = $params["url"];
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
            'email' => $email,
            'fields' => [
                'name' => $name,
            ],
            "groups" => [
                $groupId
            ],          
        ];

        // Inicializace cURL session
        $ch = curl_init($this->url);

        // Nastavení možností pro cURL
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "X-MailerLite-ApiDocs: true",
            "Content-Type: application/json",
            "X-MailerLite-ApiKey: ".$this->apiKey
        ]);

        // Provedení cURL požadavku
        $response = curl_exec($ch);

        // Získání informací o chybě, pokud existuje
        if(curl_errno($ch)){
            //echo 'Curl chyba: ' . curl_error($ch);
        }

        // Uzavření cURL session
        curl_close($ch);

        /*
        // Zpracování odpovědi
        if ($response) {
            $data = json_decode($response, true);
            print_r($data);
        } else {
            echo "Chyba při získávání dat.";
        }
        */
    }

}
