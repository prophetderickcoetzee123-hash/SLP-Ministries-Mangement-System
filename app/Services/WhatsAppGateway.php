<?php
// WhatsApp Cloud API gateway (Meta).
// Configure: whatsapp.phone_number_id, whatsapp.access_token, whatsapp.business_account_id
namespace App\Services;

final class WhatsAppGateway
{
    public static function send(string $to, string $message): string
    {
        $cfg = self::cfg();
        $phoneId = $cfg['phone_number_id'] ?? '';
        $token   = $cfg['access_token'] ?? '';
        if (!$phoneId || !$token) throw new \RuntimeException('WhatsApp not configured');
        $to = preg_replace('/\D/', '', $to);
        if (strlen($to) < 10) throw new \RuntimeException('Invalid WhatsApp number');
        $ch = curl_init("https://graph.facebook.com/v19.0/{$phoneId}/messages");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$token,'Content-Type: application/json'],
            CURLOPT_POSTFIELDS=>json_encode(['messaging_product'=>'whatsapp','to'=>$to,
                'type'=>'text','text'=>['body'=>$message]])]);
        $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($code >= 400) throw new \RuntimeException("WhatsApp HTTP {$code}: ".substr((string)$res,0,200));
        return (string)(json_decode((string)$res,true)['messages'][0]['id'] ?? 'queued');
    }
    private static function cfg(): array
    {
        $app = require BASE_PATH.'/config/app.php';
        return $app['whatsapp'] ?? [];
    }
}
