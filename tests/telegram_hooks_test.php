<?php
require_once __DIR__ . '/../scripts/telegram_hooks.php';

function checkHook($value, string $message): void { if (!$value) throw new RuntimeException($message); }

$config = ['bot_token' => 'fake-token', 'chat_id' => 42, 'user_id' => 42];
$calls = [];
$send = function ($token, $chat, $text) use (&$calls) { $calls[] = [$token, $chat, $text]; return true; };
$cwd = realpath(__DIR__ . '/..');

telegramHookNotify(['cwd' => $cwd, 'hook_event_name' => 'Stop', 'last_assistant_message' => 'Готово.'], $config, $send);
checkHook($calls === [['fake-token', 42, "Codex завершил ответ:\nГотово."]], 'final answer notification');

telegramHookNotify(['cwd' => $cwd, 'hook_event_name' => 'PermissionRequest', 'tool_input' => ['secret' => 'private']], $config, $send);
checkHook(count($calls) === 2 && strpos($calls[1][2], 'Подтвердите или отклоните') !== false &&
    strpos($calls[1][2], 'private') === false, 'permission notice without tool secrets');

telegramHookNotify(['cwd' => '/other', 'hook_event_name' => 'Stop', 'last_assistant_message' => 'wrong'], $config, $send);
telegramHookNotify(['cwd' => $cwd, 'hook_event_name' => 'Stop', 'last_assistant_message' => 'wrong'],
    ['bot_token' => 'fake-token', 'chat_id' => 42, 'user_id' => 43], $send);
checkHook(count($calls) === 2, 'other project and mismatched owner rejected');

$calls = [];
telegramHookNotify(['cwd' => $cwd, 'hook_event_name' => 'Stop', 'last_assistant_message' => str_repeat('я', 3600)], $config, $send);
checkHook(count($calls) === 3 && mb_check_encoding($calls[1][2], 'UTF-8'), 'long UTF-8 answer split');

$environment = getenv(); $environment['CODEX_TELEGRAM_CONFIG_DIR'] = '/private/tmp/no-telegram-hook-config';
$process = proc_open([PHP_BINARY, __DIR__ . '/../scripts/telegram_hooks.php'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $environment);
fwrite($pipes[0], json_encode(['cwd' => $cwd, 'hook_event_name' => 'PermissionRequest'])); fclose($pipes[0]);
$reply = stream_get_contents($pipes[1]); fclose($pipes[1]); fclose($pipes[2]);
checkHook(proc_close($process) === 0 && trim($reply) === '{}', 'permission stays with Codex when Telegram unavailable');

echo "Telegram hook tests passed\n";
