<?php
// SMS gateway abstraction - Clickatell REST or Twilio.
// Configure in config/app.php or env: sms.provider, sms.api_key, sms.sender_id
namespace App\Services;
use App\Core\Database;

final class SmsGateway
{
    /** Send one SMS. Returns provider ref or throws. */
    public static function send(string $to, string $message): string
    {
        $cfg = self::cfg();
        if ($cfg['provider'] === 'twilio') return self::twilio($to, $message, $cfg);
        if ($cfg['provider'] === 'africastalking') return self::africaTalking($to, $message, $cfg);
        return self::clickatell($to, $message, $cfg);
    }

    private static function cfg(): array
    {
        $app = require BASE_PATH.'/config/app.php';
        return $app['sms'] ?? [];
    }

    private static function clickatell(string $to, string $msg, array $c): string
    {
        $ch = curl_init('https://platform.clickatell.com/messages');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>['Authorization: '.$c['api_key'],'Content-Type: application/json','Accept: application/json'],
            CURLOPT_POSTFIELDS=>json_encode(['messages'=>[['channel'=>'sms','to'=>preg_replace('/\D/','',$to),'content'=>$msg]]])]);
        $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($code >= 400) throw new \RuntimeException("Clickatell HTTP {$code}: ".substr((string)$res,0,200));
        $j = json_decode((string)$res, true);
        return (string)($j['messages'][0]['apiMessageId'] ?? 'queued');
    }

    private static function africaTalking(string $to, string $msg, array $c): string
    {
        $user=$c['username']??''; $key=$c['api_key']??'';
        if(!$user||!$key) throw new \RuntimeException('Africa\'s Talking not configured');
        $to=preg_replace('/\D/','',$to);
        $ch=curl_init('https://api.africastalking.com/version1/messaging');
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>['apiKey: '.$key,'Accept: application/json','Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS=>http_build_query(['username'=>$user,'to'=>$to,'message'=>$msg])]);
        $res=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if($code>=400) throw new \RuntimeException("AT HTTP {$code}: ".substr((string)$res,0,200));
        $j=json_decode((string)$res,true);
        return (string)($j['SMSMessageData']['Recipients'][0]['messageId'] ?? 'queued');
    }

    private static function twilio(string $to, string $msg, array $c): string
    {
        $sid=$c['account_sid']??''; $tok=$c['auth_token']??''; $from=$c['from_number']??'';
        if(!$sid||!$tok||!$from) throw new \RuntimeException('Twilio not configured');
        $ch=curl_init("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json");
        curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_USERPWD=>"{$sid}:{$tok}",
            CURLOPT_POSTFIELDS=>http_build_query(['To'=>$to,'From'=>$from,'Body'=>$msg])]);
        $res=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if($code>=400) throw new \RuntimeException("Twilio HTTP {$code}: ".substr((string)$res,0,200));
        return (string)(json_decode((string)$res,true)['sid'] ?? 'queued');
    }
}
