# Telegram-уведомления Codex

Два обычных hook из `.codex/hooks.json` вызывают PHP CLI. `Stop` отправляет финальный текст ответа в Telegram. `PermissionRequest` отправляет короткое уведомление; разрешение или отказ выбирайте в Codex CLI. Hook всегда возвращает `{}` и не подтверждает действия. Telegram-бот не получает сообщения через `getUpdates`; демон, сокет и launchd не нужны.

Используется существующий `~/.config/codex-telegram/config.json` с полями `bot_token`, `chat_id`, `user_id`. `chat_id` и `user_id` должны совпадать и быть положительными. Каталог должен иметь права `700`, файл — `600`. Токен храните только в этом файле, не в репозитории и не в командах терминала. Нужны PHP CLI с расширениями `curl`, `json` и `mbstring`.

Проверка без сети: `php tests/telegram_hooks_test.php`. Для ручной отправки финального текста после установки hook:

```bash
printf '%s\n' '{"hook_event_name":"Stop","cwd":"/Users/rtx/projects/debtors-book","last_assistant_message":"Проверка Telegram hook"}' | php .codex/hooks/telegram_codex.php
```

Команда должна вывести `{}` и отправить сообщение владельцу бота. `PermissionRequest` также выводит `{}`, отправляет уведомление и оставляет решение в Codex CLI. Если Telegram недоступен, уведомление теряется: повторной отправки без демона нет. Сохранённые `bridge-state.json` и конфигурация бота не удаляются, но состояние диалога мостом больше не используется.

Уже открытая сессия Codex может хранить прежнюю Python-команду hook. Файл `.codex/hooks/telegram_codex.py` временно передаёт её PHP; новая сессия читает PHP-команду из `.codex/hooks.json`.
