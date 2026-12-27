<?php

namespace App\Utils;

use App\Business;
use App\MessageHistory;

class SMSUtil
{
    private const GSM_7BIT = 'GSM_7BIT';
    private const GSM_7BIT_EX = 'GSM_7BIT_EX';
    private const UTF16 = 'UTF16';

    private static $messageLength = [
        self::GSM_7BIT => 160,
        self::GSM_7BIT_EX => 160,
        self::UTF16 => 70
    ];

    private static $multiMessageLength = [
        self::GSM_7BIT => 153,
        self::GSM_7BIT_EX => 153,
        self::UTF16 => 67
    ];

    private static $gsm7bitExChar = '\\^{}\\\\\\[~\\]|€\n';
    private static $gsm7bitChars = '@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';

    private static $gsm7bitRegExp;
    private static $gsm7bitExRegExp;
    private static $gsm7bitExOnlyRegExp;

    public function __construct()
    {
        // Initialize regex expressions
        self::$gsm7bitRegExp = '/^[' . preg_quote(self::$gsm7bitChars, '/') . ']*$/u';
        self::$gsm7bitExRegExp = '/^[' . preg_quote(self::$gsm7bitChars . self::$gsm7bitExChar, '/') . ']*$/u';
        self::$gsm7bitExOnlyRegExp = '/[' . preg_quote(self::$gsm7bitExChar, '/') . ']/u';
    }

    public function detectEncoding(string $text): string
    {
        if (preg_match(self::$gsm7bitRegExp, $text)) {
            return self::GSM_7BIT;
        }
        if (preg_match(self::$gsm7bitExRegExp, $text)) {
            return self::GSM_7BIT_EX;
        }
        return self::UTF16;
    }

    public function countGsm7bitEx(string $text): int
    {
        return preg_match_all(self::$gsm7bitExOnlyRegExp, $text);
    }

    public function calculatePartOfSMS(string $text): array
    {
        // Normalize new lines
        $text = preg_replace("/(\r\n|\n|\r)/", " ", $text);
        $encoding = $this->detectEncoding($text);
        $length = mb_strlen($text, 'UTF-8');

        if ($encoding === self::GSM_7BIT_EX) {
            $length += $this->countGsm7bitEx($text);
        }

        $perMessage = self::$messageLength[$encoding];

        if ($length > $perMessage) {
            $perMessage = self::$multiMessageLength[$encoding];
        }

        $messages = (int) ceil($length / $perMessage);
        $remaining = ($perMessage * $messages) - $length;

        if ($remaining == 0 && $messages == 0) {
            $remaining = $perMessage;
        }

        return [
            'character_count' => $length,
            'remaining' => $remaining,
            'sms_count' => $messages
        ];
    }

    public function sendSMS($business_id, $mobileNumbers, $message)
    {
        // Fetch business settings
        $bussinessSetting = Business::where('id', $business_id)->first();
        $availableSMS = $bussinessSetting->sms_amount;
        $sms_settings = $bussinessSetting->sms_settings;

        if (!$availableSMS || $availableSMS == 0) {
            return [
                'status' => false,
                'message' => "Insufficient SMS balance! Please buy an SMS package."
            ];
        }

        // Calculate the total SMS count required for the message
        $sms_info = $this->calculatePartOfSMS($message);
        $totalSmsPerMessage = $sms_info['sms_count'];
        $characterCountPerMessage = $sms_info['character_count'];

        $mobileNumbersCount = count($mobileNumbers);
        $isGroup = $mobileNumbersCount > 1 ? true : false;

        if ($isGroup) {
            $totalSmsCount = $totalSmsPerMessage * $mobileNumbersCount;
        } else {
            $totalSmsCount = $totalSmsPerMessage;
        }

        // Check if there are enough SMS credits
        if ($availableSMS < $totalSmsCount) {
            return [
                'status' => false,
                'message' => "Insufficient SMS balance! You need $totalSmsCount SMS to send this message. Please buy an SMS package."
            ];
        }

        // Prepare SMS data for each mobile number
        $from_sms_settings = isset($sms_settings['sms_service']) && $sms_settings['sms_service'] == 'glorious' ? true : false;
        $url = $from_sms_settings && isset($sms_settings['glorious_url']) ? $sms_settings['glorious_url'] : env('sms_url');
        $api_key = $from_sms_settings && isset($sms_settings['glorious_key']) ? $sms_settings['glorious_key'] : env('api_key');
        $senderid = $from_sms_settings && isset($sms_settings['glorious_from']) ? $sms_settings['glorious_from'] : env('senderid');

        if(!$url || !$api_key || !$senderid){ 
            return [
                'status' => false,
                'message' => "SMS configuration is incomplete! Please check your SMS settings. OR contact with Glorious IT."
            ];
        }
        $responses = [];

        foreach ($mobileNumbers as $number) {
            $data = [
                "api_key" => $api_key,
                "senderid" => $senderid,
                "number" => $number,
                "message" => $message
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);

            // Process the response
            $dataResponse = json_decode($response, true);
            $responses[] = $dataResponse;
        }

        // Save message history
        $this->saveMessageHistory($business_id, $mobileNumbers, $message, $characterCountPerMessage, $totalSmsCount, json_encode($responses), $isGroup);
        // Update SMS balance
        $bussinessSetting->update([
            'sms_amount' => $availableSMS - $totalSmsCount,
        ]);

        return [
            'status' => true,
            'message' => 'SMS sent successfully',
            'responses' => $responses
        ];
    }

    private function saveMessageHistory($business_id, $mobileNumbers, $message, $characterCountPerMessage, $totalSmsCount, $response, $isGroup)
    {
        $mobileNumbersJSON = json_encode($mobileNumbers);

        $messageHistory = new MessageHistory();
        $messageHistory->fill([
            'business_id' => $business_id,
            'mobile_number' => $mobileNumbersJSON,
            'temp_message_id' => null,
            'message' => $message,
            'status' => 0,
            'sms_count' => $characterCountPerMessage,
            'message_count' => $totalSmsCount,
            'sms_type' => $isGroup ? 'Group' : 'Single',
            'response' => $response,
        ]);
        $messageHistory->save();
    }

    public static function maskingSmsSend($msg, $number)
    {
        $url = env('sms_url');
        $api_key = env('api_key');
        $senderid = env('maskingsenderid');
        $message = $msg;

        $data = [
            "api_key" => $api_key,
            "senderid" => $senderid,
            "number" => $number,
            "message" => $message,
            "type" => 'text'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
}
