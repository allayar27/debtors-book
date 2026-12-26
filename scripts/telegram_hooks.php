<?php
/** One-way Codex hook notifications. Permission decisions stay in Codex. */

function telegramHookNotify(array $event, array $config, callable $send): void
{
    if (($event['cwd'] ?? null) !== realpath(__DIR__ . '/..')) return;
    $chat = (int) ($config['chat_id'] ?? 0);
    if ($chat <= 0 || $chat !== (int) ($config['user_id'] ?? 0) || !is_string($config['bot_token'] ?? null) || $config['bot_token'] === '') return;

    if (($event['hook_event_name'] ?? null) === 'Stop') {
        $answer = trim((string) ($event['last_assistant_message'] ?? ''));
        if ($answer === '') return;
        $text = "Codex завершил ответ:\n" . $answer;
    } elseif (($event['hook_event_name'] ?? null) === 'PermissionRequest') {
        $text = 'Codex запросил разрешение. Подтвердите или отклоните действие в Codex CLI.';
    } else return;

    while ($text !== '') {
        $part = mb_strcut($text, 0, 3500, 'UTF-8');
        if (!$send($config['bot_token'], $chat, $part)) return;
        $text = substr($text, strlen($part));
    }
}

function telegramHookSend(string $token, int $chat, string $text): bool
{
    $handle = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
    if ($handle === false) return false;
    curl_setopt_array($handle, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['chat_id' => $chat, 'text' => $text], JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($handle);
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    curl_close($handle);
    $result = is_string($body) ? json_decode($body, true) : null;
    return $status === 200 && is_array($result) && ($result['ok'] ?? false) === true;
}

function telegramHookMain(): void
{
    try {
        $event = json_decode(stream_get_contents(STDIN), true);
        $directory = getenv('CODEX_TELEGRAM_CONFIG_DIR') ?: getenv('HOME') . '/.config/codex-telegram';
        $path = $directory . '/config.json';
        if (is_array($event) && is_dir($directory) && (fileperms($directory) & 0077) === 0 &&
            is_file($path) && (fileperms($path) & 0077) === 0) {
            $config = json_decode(file_get_contents($path), true);
            if (is_array($config)) telegramHookNotify($event, $config, 'telegramHookSend');
        }
    } catch (Throwable $error) {
        // Notification failures must not change Codex's permission decision.
    }
    echo "{}\n";
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) telegramHookMain();
