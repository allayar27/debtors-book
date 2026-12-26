# Запуск Debtors Book в production

Нужны Docker Compose 2.24.4 или новее, Bash, curl, gzip, tar и доступ к реестру образов. Запускайте команды из корня проекта. Для локальной разработки используйте обычный `docker compose`.

## Образы Docker Hub

Сервер загружает три образа из `docker.io/allayar/debtors-book`. Для каждого релиза используйте новый тег. Скрипты используют локальный образ, если тег уже есть на сервере.

Для публикации соберите все три образа из одной версии кода под архитектуру сервера. В публичном репозитории доступны исходники приложения из PHP-образа.

```bash
IMAGE_REPOSITORY=docker.io/allayar/debtors-book
RELEASE=1.0.0
docker build --target production -f docker/php/Dockerfile -t "$IMAGE_REPOSITORY:app-$RELEASE" .
docker build -f docker/nginx/Dockerfile -t "$IMAGE_REPOSITORY:nginx-$RELEASE" .
docker build -f docker/mysql/Dockerfile -t "$IMAGE_REPOSITORY:db-$RELEASE" .
docker push "$IMAGE_REPOSITORY:app-$RELEASE"
docker push "$IMAGE_REPOSITORY:nginx-$RELEASE"
docker push "$IMAGE_REPOSITORY:db-$RELEASE"
```

## Настройки сервера

Скопируйте на сервер `compose.yaml`, `compose.production.yml`, `deploy/scripts/` и `.env.production.example`. Создайте конфигурацию один раз.

```bash
umask 077
cp -n .env.production.example .env.production
chmod 600 .env.production
```

Заполните `.env.production` в редакторе. Укажите те же `IMAGE_REPOSITORY` и `RELEASE`, адрес сайта `APP_URL=https://ваш-домен` и SMTP с STARTTLS. Для новой установки создайте ключ командой `openssl rand -base64 32` и добавьте к результату префикс `base64:`. Для переноса используйте прежний `APP_KEY`. Сохраните ключ отдельно от резервных копий. Для двух разных паролей MySQL выполните `openssl rand -hex 32` дважды.

Сохраните имя проекта `COMPOSE_PROJECT_NAME` при обновлениях. Оно определяет имена томов. Убедитесь, что переменные в оболочке не переопределяют значения из файла. Смена паролей в файле сама по себе не меняет пароли существующего MySQL.

На сервере настройте HTTPS и перенаправление с HTTP на HTTPS. В блоке HTTPS вашего внешнего Nginx задайте точный домен и передавайте IP клиента через `X-Real-IP`. Порт должен совпадать с `PRODUCTION_PORT`.

```nginx
client_max_body_size 16m;
location / {
    proxy_pass http://127.0.0.1:8080;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-Proto https;
}
```

## Установка и обновление

Для пустой базы выполните `./deploy/scripts/deploy.sh`. Скрипт создаёт таблицы, сверяет журнал и проверяет HTTP. После регистрации владельца назначьте администратора по проверенному адресу через MySQL. Регистрация создаёт обычных пользователей.

Для существующей базы сначала проверьте миграции на восстановленной копии. При переходе со старой общей книги проверьте владельца с ID 1. Миграции назначают ему роль администратора и закрепляют за ним старых должников. После сверки удаляется столбец `debtors.balance`.

Для обновления поменяйте `RELEASE` в `.env.production` и запустите `./deploy/scripts/update.sh`. На время копирования и миграций сайт будет недоступен. Если проверка завершится ошибкой, проверьте состояние базы и журнал до возобновления записи.

Для возврата на совместимую с текущей схемой версию укажите её тег в `.env.production` и выполните `./deploy/scripts/rollback.sh`. Перед сменой версии MySQL проверьте совместимость файлов базы. Восстановление данных выполняется отдельно.

## Проверка и резервные копии

```bash
./deploy/scripts/health-check.sh
./deploy/scripts/logs.sh app
./deploy/scripts/backup.sh
```

Запускайте резервное копирование регулярно. Для согласованной копии остановите запись. В каталоге `backups/<имя проекта>/` каждая завершённая копия содержит `database.sql.gz`, `uploads.tar.gz` и маркер `complete`. После успешной выгрузки скрипт удаляет завершённые копии старше 30 дней. Копируйте архивы на отдельный носитель и проверяйте восстановление на изолированной базе.

Для ручных команд используйте оба файла Compose и production-окружение.

```bash
docker compose --env-file .env.production -f compose.yaml -f compose.production.yml ps
```
