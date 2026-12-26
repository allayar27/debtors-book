# План: Laravel 13 и локальный Docker на PHP 8.3

Branch: feature/laravel13-php83-docker
Created: 2026-12-24
Режим: Full. Статус: миграция и Docker-запуск выполнены; Tasks 1–5, 7–13 проверены. Task 6: код/автотесты/HTTP готовы, ручная браузерная приёмка остаётся открытой из-за недоступного плагина. История отложенных ошибок ниже отражает состояние на 2026-12-24. Повторная проверка 2026-12-26 после исправления денежных сценариев, восстановления пароля, массового удаления должников, ролей, регистрации и изоляции долговых книг: полный PHPUnit 66 тестов, 271 проверка, OK. CI переведён на полный набор; фактический GitHub Actions run и браузерная приёмка остаются открытыми. Локальный dump перед миграцией владельца: `/private/tmp/debtors-book-owner.bfn2yX/debtors-book.sql`; 2 из 2 должников закреплены за ID `1`, 3 операции сохранены.
Исходный HEAD: `c5dd3e3bd5bfa3a440e48ee0cbf11ff58bfa5b22`.

## Original Request

давай начни планировать настройки проекта  для миграции на Laravel 13 и Docker PHP 8.3!

## Settings

- Testing: yes
- Logging: standard
- Docs: yes
- Commit strategy: incremental-at-end
- Development methodology: implementation-first
- Язык общения и плана: русский; технические идентификаторы сохраняются.
- Git: отдельная ветка от текущего checkout; `git commit`, `git pull`, `git push` запрещены постоянным правилом пользователя. Стратегия выше задаёт лишь логические группы изменений; автоматические коммиты и задачи коммитов исключены.
- Подтверждено пользователем: новая пустая локальная база; приложение `http://localhost:8080`; тесты, документация и отдельная ветка нужны; дополнительных ограничений не заявлено.
- После планирования остановиться. Начало исполнения — через `$aif-implement`.

## Requirements Reconciliation

Приоритет: явная цель и подтверждения пользователя → ограничения проекта и `.agents/skills/laravel-upgrade/SKILL.md` → существующие контракты кода → официальные upgrade guides. README описывает старое окружение и не задаёт целевые версии.

| Требование / сочетание | Источник | Приёмка |
|---|---|---|
| Итог PHP 8.3 + Laravel 13, полный локальный Docker | Запрос пользователя и подтверждение настроек | PHP и Artisan внутри контейнера показывают целевые версии; host PHP/Composer не нужны |
| Промежуточные переходы 8 → 9 → 10 → 11 → 12 → 13 | `laravel-upgrade/SKILL.md`, раздел 3; официальные guides | Расчёт зависимостей, boot и проверки после каждого шага; не переходить через непроверенный этап |
| Новая БД, первый запуск | Подтверждение пользователя; `database/migrations/*` | `migrate`, явное создание локального пользователя; схема и таблица migrations созданы |
| Существующий локальный volume, повторный запуск | Сохранность данных; денежные поля `DECIMAL(10,2)` | Ключ, пользователи, должники, транзакции и аватары сохраняются после down/up без удаления volumes |
| Тестовый запуск | `phpunit.xml`, `tests/Feature/*`, `.env.testing` | Отдельная test-БД и пользователь без прав на dev-БД; почта array; тесты не могут очищать dev-БД |
| Авторизация: гость / вошедший пользователь | `routes/web.php`, `AuthController`, `tests/Feature/Auth/*` | Форма входа, отказ при неверном пароле, доступ и редиректы, logout |
| Долг credit / возврат debit; создание / изменение / удаление | `Debts.php`, `PaidDebts.php`, существующие component tests | Знаки, суммы и баланс сохраняют исходные правила; данные одного должника не заменяют данные другого |
| Формы и JS после Livewire 2 → 3 | `app/Http/Livewire/*`, `resources/views/livewire/*` | Поиск/фильтры, события и payload, модальные окна, пагинация, Select2 и массовое выделение работают |
| Аватар и локальная почта | `config/filesystems.php`, `UserProfile.php`, `UpdateUserPassword.php` | Изображение читается по HTTP и после restart; письмо попадает в Mailpit, а не внешнему получателю |

Исследовательского файла, roadmap и архитектурного артефакта нет; результаты переписки и чтения кода включены непосредственно в этот план. Перенос существующей внешней/production-БД не входит в подтверждённый объём.

### Согласованное изменение маршрута 2026-12-24

Пользователь ответил «да» на предложение применить изменения guides 9–13 последовательно, но зависимости устанавливать сразу для Laravel 13, сохранив защиту Composer. Это уточнение заменяет требование установки и runtime-проверки каждого промежуточного major в таблице и общем gate ниже: Laravel 9 и Carbon 2 фактически отклонены Composer из-за advisories. Защита не отключалась. Tasks 4–9 остаются группами совместимых изменений по guides, но используют единый целевой vendor; полная функциональная проверка выполняется после завершения адаптации Livewire и PHPUnit. Task 3 runtime-часть временно блокируется отсутствующим vendor и завершается сразу после его установки/boot; это уточнение порядка сохраняет все её проверки и не отмечает их выполненными заранее.

Подготовленный isolated dry-run для Laravel 13 прошёл: framework 13.49.0, Livewire 3.8.15, PHPUnit 12.5.50, Tinker 3.2.0, Query Builder 6.4.4, Ignition 2.12.1 (новейшая 2.13 требует PHP 8.4). Проектные manifests на момент расчёта не менялись; dry-run не является установкой или итоговым аудитом.

Пользователь отдельно отложил исправление старых ошибок балансов/пароля: «нет пока отложим эту правку сделаем его позже». В Task 10 они сохраняются воспроизводимыми тестами группы `known-baseline`; обычные проверки миграции и CI запускаются с явным `--exclude-group known-baseline`, отдельный запуск этой группы остаётся красным. Bare PHPUnit также показывает эти падения. Это согласованное ограничение готовности, не исправление и не скрытое ослабление проверок.

## Исходное состояние и решения

- Lock фиксирует Laravel 8.83.26, Livewire 2.10.7 и PHPUnit 9.5.26. Корень требует PHP `^7.3` и Laravel `^8.0`; это нужно согласованно изменить вместе с зависимостями.
- В этой сессии CLI: PHP 8.3.30, Composer 2.9.7. Сетевые проверки Packagist/GitHub прошли после запуска с разрешением вне sandbox. Доменная ошибка внутри sandbox не доказывает неисправность DNS Mac; системный DNS менять не требуется.
- `composer diagnose` сообщил о проблемах безопасности установленного Composer и о неправильном JSON-типе `stability-flags` / `platform-dev` в старом lock. `composer validate` отдельно признал manifest валидным; диагностики не эквивалентны. Новый Composer используется в Docker, глобальный Composer Mac не обновляется в этой задаче.
- Финальный runtime: PHP 8.3 FPM на Debian, Nginx, MySQL 8.4, Mailpit. Точные доступные patch tags/digests фиксируются при реализации. Для Composer начальная проверяемая цель — 2.11.4 или более новая исправленная стабильная версия, поддерживающая выбранный PHP.
- Compose-проект `debtors-book-local`; приложение `127.0.0.1:8080`, Mailpit UI `127.0.0.1:8025`; MySQL и SMTP наружу не публикуются. Порты проверяются до старта, занятые службы не останавливаются автоматически.
- Исходники bind-mount в `/var/www/html`, shared vendor volume для app и nginx, существующий storage сохраняется в bind-mount; MySQL — отдельный именованный volume. Nginx document root только `/var/www/html/public`, `/storage` и `/vendor/livewire` читаются через согласованные mounts. Не маскировать существующие файлы storage пустым volume.
- `QUEUE_CONNECTION=sync`, file cache/session и `BROADCAST_DRIVER=log` сохраняются. Активных scheduled tasks нет; worker, scheduler, Redis и WebSocket-сервер не добавляются.
- Livewire 3.8.15 заявляет Laravel 13 в require; выбирать исправленную стабильную ветку `^3.8.15`, подтверждённую solver и аудитом. Livewire 4 не требуется. Каталог `App\\Http\\Livewire` сохранить явной конфигурацией.
- Сохранить `bootstrap/app.php`, Kernel, providers и текущие маршруты. Не заменять проект новым skeleton, не вводить DDD/новую структуру.
- Mix 5 указан в package.json, однако проверенные шаблоны используют `public/admin/**` и не подключают Mix entrypoints. Постоянный Node-сервис и переход на Vite не планируются. При полном поиске сначала подтвердить отсутствие потребителей; если найдётся реальная сборка, разрешить её зависимости отдельным явным уточнением плана. Остальные CDN в шаблонах означают, что полностью автономная работа браузера без интернета не обещается.
- Новые поля, foreign keys и переустройство денежной модели не нужны. Исторические migrations не переписывать без конкретного блокера.

## Tasks

### Этап 1. Воспроизводимое окружение и исходные проверки

- [x] Task 1: Сохранить восстанавливаемую исходную точку и определить baseline.
  - Files: `composer.json`, `composer.lock`, `.env.example`, `.env.testing`, `app/`, `resources/`, `database/`, `tests/`, `.github/workflows/`; резервная копия вне рабочего дерева.
  - До правок сохранить код, lock и текущие пользовательские tracked/untracked изменения, включая README, docs, scripts, `.agents/` и `.codex/`. Не включать секреты в вывод и не использовать stash/reset для очистки.
  - Зафиксировать прямые пакеты, платформу, расширения, scripts/plugins и реально используемые Query Builder/Pusher/IDE Helper/Debugbar. Совместимый baseline запускать только изолированно; постоянный PHP 7.4 стек не нужен. Если старый lock нельзя безопасно установить, записать ограничение baseline, не объявлять старые тесты успешными.
  - Проверить ожидаемое поведение по существующим Auth/Blade/Component tests и указанным ниже старым дефектам. Ошибки baseline отличать от регрессий.
  - Проверка: backup можно прочитать; SHA256 и diff исходных manifests известны; перечень исходных ограничений подтверждён.
  - Логи: stdout, INFO версии и этап, WARN недоступный baseline, ERROR backup/платформа; без содержимого env и персональных данных.
  - Выполнено 2026-12-24: backup `/private/tmp/debtors-book-preupgrade.IORKxf/worktree.tar.gz` проверен чтением списка (2986 записей); рядом tracked.patch, git-status.txt и manifests.sha256. SHA256 lock `1fa8c81ffe8bc9f06ddd700c0ffc2a4875255e96af21497a70d50fc7350fccc2`. Vendor отсутствует: baseline runtime tests не запускались; исходный lock блокирует PHP 8.3. Найдены только неактивный JS-пример Pusher и конфигурация IDE Helper, потребителей Spatie QueryBuilder и Mix bundles не найдено. Docker Desktop запущен, daemon 29.9.3 отвечает при разрешённом доступе к socket.

- [x] Task 2: Создать минимальный локальный Docker-стек. Зависит от 1.
  - Files: `compose.yaml`, `docker/php/Dockerfile`, `docker/nginx/default.conf`, `.dockerignore`, `.env.example`, `.gitignore`, при необходимости `config/logging.php`.
  - PHP 8.3 FPM + проверенный Composer; установить требуемые Laravel/пакетами расширения, включая pdo_mysql, mbstring, XML/DOM, curl, zip, fileinfo; GD для image fixtures/uploads. Проверить реально загруженные модули.
  - Nginx с front controller и запретом доступа к dotfiles; app, nginx, MySQL и Mailpit в Compose network; DB healthcheck и `service_healthy` для зависимых операций.
  - Создать отдельного ограниченного dev DB-user; `DB_HOST=db`, DB_DATABASE с именем проекта, локальный SMTP `mailpit:1025`, APP_URL с портом 8080. Не копировать реальные SMTP/AWS/Pusher credentials. Сохранить .env если уже есть.
  - Согласовать UID/права записи app в storage/bootstrap/cache и чтение Nginx, без chmod 777; bind-mount не должен скрывать vendor из образа. Определить один общий vendor volume, и устанавливать туда зависимости через app.
  - `LOG_LEVEL=info` должен управлять существующими каналами, где сейчас жёстко задан debug; INFO/ERROR приложения доступны в storage/logs и через выбранный канал, nginx/FPM — docker compose logs.
  - Проверка: compose config, сборка образа, PHP/Composer version и php -m, DNS/HTTPS Packagist/GitHub внутри app, db ready. До миграции зависимостей app может ещё не boot.
  - Логи: INFO готовность сервисов, ERROR build/healthcheck; не печатать полный compose config с секретами.
  - В работе 2026-12-24: созданы compose.yaml, Dockerfile, nginx config, .dockerignore; локальный .env создан только при отсутствии; уровни logging управляются LOG_LEVEL. `docker compose config --quiet` и PHP lint logging прошли. Первая сборка/загрузка образов выполняется; runtime проверки и готовность DB ещё не подтверждены. PHP base manifest `sha256:9fb1ae5da3e6593cf37d1194317f3334325f5fbd8f75f7c6d9dba6467e1ceba5`, Composer 2.11.4 `sha256:e9b7acaf51666397cca0df2e570b7e1bf01a3bb8154737244025b6e215baaa0e`.
  - Завершено 2026-12-24: образ собран; PHP 8.3.38, Composer 2.11.4, все необходимые расширения доступны; Packagist HTTP 200, GitHub OK, self-audit Composer OK. MySQL healthy; app/nginx/mailpit запущены, `nginx -t` проходит. App-user может писать storage, bootstrap/cache и vendor. `diagnose` ещё сообщает старые JSON-типы lock (Task 4) и отсутствие ключей self-update: глобальное самообновление Composer не используется. Проверка boot приложения ожидает обновления vendor.

- [x] Task 3: Изолировать тестовую БД и подготовить безопасный первый вход. Зависит от 2.
  - Files: `compose.yaml`, `docker/mysql/init-test-db.sql`, `.env.testing`, `phpunit.xml`, `database/seeders/LocalDevelopmentSeeder.php`, `.env.example`.
  - Создать `debtors_book_testing` и отдельного пользователя с правами только на неё. Для существующего volume отдельно применить тот же ограниченный init SQL: entrypoint-init автоматически исполняется только на новом volume. Не выдавать тестовому пользователю права на dev-БД.
  - Принудительно задать testing/MySQL host=db и test DB credentials, cache=array, mail=array, queue=sync; исключить наследование DATABASE_URL и config cache из другой среды. RefreshDatabase разрешён лишь после проверки текущей БД и прав.
  - Локальный seeder с guard `local` и идемпотентным demo-user; запуск только явно, не из production/default startup. Сохранять существующий пароль при повторном seed; исходные фабрики/DatabaseSeeder доступны тестам.
  - APP_KEY генерировать только если отсутствует; обычный startup не запускает seed, migrate:fresh или регенерацию ключа. Bootstrap описывается последовательностью существующих команд, новый shell-wrapper не нужен.
  - Проверка: test-user получает отказ при доступе к dev-БД; демонстрационный логин известен; повторный seed не увеличивает число demo-users; после появления совместимого vendor выполнить baseline tests в изоляции.
  - Логи: INFO имя окружения/БД и результат bootstrap; ERROR при небезопасной изоляции. Пароли и APP_KEY не логировать.
  - Подготовлено: init SQL, принудительные PHPUnit env, guard в CreatesApplication до RefreshDatabase, local-only seeder. SQL применён к новой test-БД; test-user SELECT/SHOW GRANTS успешны, доступ к dev-БД отклонён MySQL 1044. PHP lint и проверка forced XML settings прошли. APP_KEY/bootstrap/повторный seed и полноценные tests ожидают совместимого vendor.
  - Завершено после установки vendor: APP_KEY создан только для пустого значения, migrations применены; демо-вход создан, повторный seed не изменяет число пользователей и хеш пароля; non-local guard отклоняет запуск. Полный PHPUnit выполняется после адаптации его формата (Task 5) и Livewire (Task 6).

### Этап 2. Последовательное обновление приложения

Общий gate для задач 4–9: прочитать guide конкретного перехода; обновить согласованные root requirements; сначала solver dry-run, затем update с тем же списком пакетов, `--with-all-dependencies --no-plugins --no-scripts`; проверить удаления и scripts; только после проверки выполнить autoload/package discovery. На каждом шаге нужны validate, platform requirements, boot/routes, затронутые тесты, аудит и clean install из lock в изолированном каталоге. Если исходный код или тесты не boot, исправить причины в пределах перехода до следующего major. Не удалять lock, не отключать advisory blocking и не применять `--ignore-platform-reqs`. Если EOL advisory блокирует промежуточный релиз, остановиться и уточнить метод перехода; обход защиты не является частью плана.

- [x] Task 4: Laravel 8 → 9 и замена устаревших интеграций. Зависит от 3.
  - Files: `composer.json`, `composer.lock`, `app/Http/Kernel.php`, `app/Http/Middleware/TrustProxies.php`, `config/filesystems.php`, `config/mail.php`, затронутые tests.
  - Заменить Fideloper proxy и Fruitcake CORS встроенными middleware Laravel; сохранить конфигурацию CORS и доверенных заголовков, заменить удалённый HEADER_X_FORWARDED_ALL поддерживаемой явной маской.
  - Заменить fzaninotto/faker на fakerphp/faker, facade/ignition — совместимым обработчиком ошибок. Подобрать ветки остальных root packages по реальным constraints; свежая Livewire 2 поддерживает Laravel 9/10, но старый locked 2.10.7 не считать совместимым с будущими major автоматически.
  - Устранить ошибочный тип двух пустых полей lock минимально, если он мешает расчёту; не переписывать lock вручную целиком. Итоговый lock создаётся Composer.
  - Проверить Flysystem 3: пути avatars и старые публичные URL; Symfony Mailer: Mailable/SMTP Mailpit. Если промежуточные пакеты действительно исключают PHP 8.3, временный изолированный toolchain допускается только для этого шага с фиксацией платформы; целевой образ остаётся 8.3.
  - Приёмка: общий gate, Auth/Blade, mail/storage smoke, без новых ошибок после framework middleware.
  - Логи: INFO версии и выполненный gate, ERROR solver/discovery, WARN deprecations в штатном журнале.
  - Выполнено в согласованном целевом vendor Laravel 13: framework proxy/CORS, Faker/Ignition, согласованные root packages и новый lock. Dry-run и update успешны, audit без advisories; dump-autoload/package:discover, validate и check-platform-reqs успешны. 16 проектных routes отображаются, GET / через Nginx HTTP 200. Проверены запись/чтение/удаление собственного временного файла в avatars и доставка Mailable через Symfony Mailer в Mailpit. Это не заявление об успешной проверке всех страниц/интерактивности до Task 6.

- [x] Task 5: Laravel 9 → 10. Зависит от 4.
  - Files: `composer.json`, `composer.lock`, `phpunit.xml`, `config/logging.php`, затронутые providers/tests.
  - Совместно рассчитать Collision, PHPUnit, Tinker, Ignition, Debugbar, IDE Helper и Spatie Query Builder. Пакет не удалять только ради solver: подтвердить отсутствие потребителей по всему репозиторию; при использовании выбрать совместимую поддерживаемую ветку.
  - Проверить Monolog 3, удалённые методы/сигнатуры и актуальный PHPUnit XML. Сохранить старую структуру приложения и имена маршрутов.
  - Приёмка: общий gate на PHP 8.3; реальная страница и компонент с доступом к MySQL, а не только artisan --version.
  - Логи: INFO checkpoint, ERROR PHP/Monolog/тесты, без новых подробных логов каждого CRUD.
  - Выполнено на целевом vendor: Monolog 3 и согласованные dev tools, source XML для PHPUnit 12. AuthTest: 4 tests / 10 assertions, OK; baseline старого vendor не запускался. Checkpoint `/private/tmp/debtors-book-preupgrade.IORKxf/checkpoint-framework13.tar.gz`. Каталог команд после изменения composer.json: revision_sha256 `2c270bd42caa6e2f6b4a7d7c0691381abc26be88d4c93ffd601d4b91a250d615`.

- [ ] Task 6: Livewire 2 → 3 с сохранением интерфейса. Зависит от 5.
  - Files: `composer.json`, `composer.lock`, `config/livewire.php`, `app/Http/Livewire/*`, `resources/views/livewire/**`, `resources/views/layouts/app.blade.php`, `tests/Feature/Component/*`.
  - Выбрать исправленную стабильную ветку Livewire 3; сохранить class_namespace `App\\Http\\Livewire`, layout и Bootstrap pagination. Не переносить компоненты в новые каталоги.
  - Согласованно заменить emit/dispatchBrowserEvent, Livewire.emit/Livewire.on и test assertions. Сохранить имена событий, именованные параметры и JS payload; проверить delete-confirm/deleteConfirmed, created/updated/deleted, открытия/закрытия окон.
  - Явно сохранить немедленную реакцию поиска/фильтров через подходящие `.live`/`.change`, deferred формы и Select2 bridge. Проверить `$listeners`, массовое выделение и сброс страницы при изменении фильтров.
  - Убрать отдельную загрузку Alpine 2 и дублирующий несовместимый persist plugin; использовать совместимый единственный Alpine runtime Livewire. Проверить file upload, preview, имя пользователя и notification navbar.
  - Приёмка: component tests с новыми assertions, Blade tests и ручной браузерный цикл форм, JS console и network без ошибок. HTTP 200 страницы не заменяет проверку интерактивности.
  - Логи: существующие Laravel ошибки и браузерная console при проверке; INFO итог каждого сценария, ERROR потерянное событие/запрос.
  - Реализация готова: config/livewire.php сохраняет namespace/layout/Bootstrap, dispatch и assertions мигрированы, live/change bindings и JS event consumers обновлены, старый Alpine/persist CDN удалён. Исправлен единый root Home и отсутствовавший id image preview. PHPUnit: 29 tests / 80 assertions, OK. Браузерная часть не выполнена: browser runtime падает на отсутствующем `browser/26.1002.52244/scripts/browser-service.mjs`; поэтому checkbox остаётся открытым. Остальные этапы продолжаются по готовому PHP/API-контракту, ручная UI-приёмка сохраняется как отдельный незакрытый gate.
  - Дополнительно снято дублирующее подключение Bootstrap 5 beta: UI использует Bootstrap 4 из public/admin; найденные data-bs-toggle/target/dismiss в users/debtors/debts/paid-debts приведены к Bootstrap 4 data-toggle/target/dismiss. Финальный прогон после этой правки: 36 tests / 110 assertions OK, Laravel 13.49.0, HTTP / 200. Реальные HTTP signed Livewire calls подтверждают modal event payload, но не исполнение DOM/JS в браузере.

- [x] Task 7: Laravel 10 → 11. Зависит от 6.
  - Files: `composer.json`, `composer.lock`, `bootstrap/app.php`, `app/Http/Kernel.php`, `app/Providers/*`, `config/*`, tests по необходимости.
  - Сохранить существующую bootstrap/Kernel структуру; менять только несовместимые API и bindings. Проверить auth contracts, middleware aliases и packages/providers. Исторические migrations с DECIMAL и foreignIdFor не переустраивать.
  - Приёмка: общий gate; полный существующий suite в изолированной MySQL test-БД, сравнение с baseline.
  - Логи: INFO этап, ERROR auth/container/migrations; не увеличивать область логирования запросов.
  - Проверено на целевом vendor: прежняя bootstrap/Kernel/provider структура работает, Auth/Blade/Component suite 29/80 OK; packages discovery и миграции без новых дублей успешны. Пакетов с отдельными Sanctum/Passport migrations, change() и custom auth contracts нет. Историческая схема не изменялась. Неиспользуемый binding отсутствующих profile actions оставлен вне области миграции.

- [x] Task 8: Laravel 11 → 12 и Carbon 3. Зависит от 7.
  - Files: `composer.json`, `composer.lock`, `app/Models/{User,Debtor,Transaction}.php`, `app/Http/Livewire/{Home,Debts,PaidDebts,DebtorHistory,TransactionHistory}.php`, соответствующие tests при необходимости.
  - Проверить parse/date accessors, today/yesterday, диапазоны месяца и фильтры whereDate/whereBetween; сохранять текущий timezone и формат даты, не вводить новые правила срока/переплаты.
  - Приёмка: общий gate и граничные даты/суммы на репрезентативных factories/migrations проекта.
  - Логи: INFO версии и результаты дат, WARN deprecations; даты реальных пользователей в вывод не включать.
  - Проверено: TransactionHistoryDatesTest на MySQL и проектных factories/migrations покрывает текущий/предыдущий месяц, today/yesterday, включённые границы диапазона и форматы даты; 1 test / 8 assertions, OK. Asia/Tashkent сохранён. Изменения модели дат не потребовались.

- [x] Task 9: Laravel 12 → 13, финальный lock и PHP 8.3. Зависит от 8.
  - Files: `composer.json`, `composer.lock`, `phpunit.xml`, `config/{cache,session}.php`, `app/Http/Middleware/VerifyCsrfToken.php`, `docker/php/Dockerfile`, затронутые tests.
  - Итог `php: ^8.3`, `laravel/framework: ^13.0`; проверить PHPUnit 12 и Tinker 3 по guide, а также все root packages. Не добавлять отсутствующие Pest, Boost или AI-пакеты только из примеров документации.
  - Проверить CSRF/request forgery поведение текущего middleware, Bootstrap pagination view names, cache serialization и session/cookie defaults. Сохранить явные текущие настройки, когда они задают прежнее поведение.
  - Зафиксировать финальные patch versions/digests Docker и Composer, реальную платформу, требуемые расширения; `check-platform-reqs` проверяет реальный runtime, а не эмуляцию config.platform.
  - Приёмка: общий gate, полный suite, audit; чистые installs с dev и отдельно --no-dev в разных каталогах/volumes. Старые dev packages не должны требоваться для production boot.
  - Логи: INFO итоговые версии, ERROR lock/platform/audit; не маскировать advisory или неисправный сценарий.
  - Выполнено: final vendor PHP 8.3.38 / Laravel 13.49.0 / Livewire 3.8.15 / PHPUnit 12.5.50; source images закреплены по digest. Lock validate, platform requirements, package discovery и audit проходят. Отдельные clean installs с dev и --no-dev, включая scripts, artisan version и routes, успешны: `/tmp/debtors-book-clean.*` внутри app, журнал `/private/tmp/debtors-book-preupgrade.IORKxf/clean-install.log`. Проверки CSRF/HTTP/restart выполняются в Task 11; браузерный gate Task 6 остаётся открытым.

### Этап 3. Проверка полного локального запуска

- [x] Task 10: Дополнить проверки контрактов, где существующего покрытия недостаточно. Зависит от 9.
  - Files: `tests/Feature/Auth/AuthTest.php`, `tests/Feature/Component/*`, `tests/Feature/Blade/*`, новые узкие tests рядом; factories только при необходимости воспроизводимости.
  - Покрыть несколько должников и операций, credit/debit, частичный/полный возврат, edit/delete, точность DECIMAL, фильтр дат, уведомления и аватары. Проверить авторизацию по фактическим маршрутам; не изобретать tenant-модель, отсутствующую в схеме.
  - Использовать реальные проектные migrations и factories. Не закреплять ошибочную выборку первой записи как правильный контракт; документировать старое падение отдельно от регрессии.
  - Проверить forgot-password письмо в Mailpit и последующий вход; известная проблема хеширования отмечена ниже. Если она подтверждается, не объявлять сценарий рабочим и не расширять upgrade молча до исправления auth/business-логики.
  - Приёмка: существующие тесты и новые проверки исполнены, новые регрессии устранены; известные исходные дефекты перечислены явно. Наличие нерешённого критического сценария ограничивает заявление о готовности.
  - Логи: штатный stdout PHPUnit, INFO количества/результаты, ERROR различия баланса и событий; без паролей из писем.
  - Подтверждено targeted run: 6 тестов, 5 падений существующей логики; пользователь отложил исправления. Четыре денежных сценария и forgot-password помечены `known-baseline`; рабочий decimal-credit сценарий остаётся в проверках миграции. Цель остатка Task 10 — положительные проверки UI-контрактов, загрузки/уведомлений и явная документация известных ошибок.
  - Завершено: `vendor/bin/phpunit --exclude-group known-baseline`: 36 tests / 110 assertions, OK. Покрыты модальные события, именованный payload профиля, file upload и публичный URL, Bootstrap pagination/выделение страницы, DB notifications, даты и decimal-credit. Группа known-baseline содержит 5 согласованно отложенных ошибок, bare suite не объявляется зелёным. Логика балансов/хеширования пароля не исправлялась.

- [x] Task 11: Проверить первый запуск, повторный запуск и сохранность данных. Зависит от 9, 10.
  - Files: `compose.yaml`, `docker/nginx/default.conf`, `docker/php/Dockerfile`, `.env.example`, storage symlink/config только при обнаруженной проблеме.
  - Выполнить на новой dev-БД `migrate`, явный LocalDevelopmentSeeder, `storage:link`; открыть `/`, войти, проверить основные страницы, добавить должника/операции и аватар, проверить локальную почту.
  - Выполнить down/up без `-v`, повторить bootstrap безопасным способом: APP_KEY, данные и avatar URL должны сохраниться. Test suite не должен удалять контрольного dev-должника.
  - Проверить HTTP к Livewire assets, uploads и public/admin; `.env`/исходники через Nginx недоступны. Не принимать доступность только CLI за работающий веб-стек.
  - Логи: INFO контрольные записи/идентификаторы без PII, ERROR permission/asset/migration/HTTP, существующие docker compose logs.
  - Проверено: HTTP login, 10 защищённых страниц, 419 без CSRF, два реальных signed Livewire update вызова с ожидаемыми событиями, JS asset, байты avatar, запрет .env/.git/composer.json, Mailpit SMTP. После build/down/up без -v ключ, демо-вход, DECIMAL-записи и avatar сохранились; migrate сообщает Nothing to migrate, seed повторяется без сброса. После restart HTTP smoke снова успешен. Удалены только собственные помеченные fixture records/файл/notifications, демо-пользователь сохранён. HTTP проверка не заменяет открытый браузерный gate Task 6.

- [x] Task 12: Обновить существующие CI проверки под целевое окружение. Зависит от 9, 10.
  - Files: `.github/workflows/laravel.yml`, `.github/workflows/deploy.yml`.
  - Обновить оба workflow с PHP 7.4 до 8.3 и исправленного Composer; запускать install из lock, платформенную валидацию и PHPUnit с выделенной MySQL test-БД. Сохранить branch triggers; не превращать deploy.yml в настоящий deploy.
  - Добавить проверку сборки/конфигурации Docker там, где она подтверждает локальный путь. SQLite не считать достаточным подтверждением MySQL-контрактов.
  - Приёмка: конфигурация и локальный эквивалент команд проверены; без push фактический GitHub Actions run не утверждать состоявшимся.
  - Логи: стандартный CI stdout, INFO этапы, ERROR build/test; секреты в env/logs не выводить.
  - Выполнено: оба workflow используют тот же Docker PHP 8.3 / MySQL 8.4 и исправленный Composer; ветки сохранены, deploy.yml не выполняет деплой. Изолированные тесты запускаются с явным --exclude-group known-baseline, отложенная группа выполняется отдельным non-blocking step. Локальные эквиваленты validate/platform/audit/build/tests прошли (36/110); YAML проверен системным Ruby/Psych (Symfony YAML не установлен, зависимости ради проверки не добавлялись). Фактический GitHub Actions run не запускался, push не выполнялся.

- [x] Task 13: Описать воспроизводимый запуск и откат через `$aif-docs`. Зависит от 11, 12.
  - Files: `README.md`, `docs/docker-local.md`, указатель в README; сохранить пользовательский текст и `docs/telegram-bridge.md`.
  - Указать требования Docker/Compose, версии, build/install/up, key/migrate/локальный seeder/storage:link, URL сайта и Mailpit, тестовую БД, команды тестов, просмотр логов, stop/start и диагностику сети внутри контейнера.
  - Убрать `migrate:fresh --seed` как стандартную инструкцию. Разъяснить, что down -v удаляет базу и не относится к нормальному restart, а существующая внешняя БД не импортируется автоматически.
  - Описать demo-login без секретов других сред, сохранение APP_KEY и storage, отдельную чистую no-dev проверку, оставшиеся CDN и подтверждённые старые дефекты. Не заявлять проверку сценария без результата.
  - Приёмка: команды инструкции соответствуют фактическому Compose и повторяют успешно проверенный путь без PHP/Composer на Mac.
  - Логи: INFO итог проверки команд, WARN непроверенный CI/старые ограничения; новый файл отчёта сверх инструкции не создавать.
  - Выполнено через aif-docs: README (62 строки) и docs/docker-local.md, демо-вход, guard-команды ключа/storage, init SQL, тесты/known-baseline, restart/rollback, ограничения браузера/CI/CDN. 7 относительных ссылок проверены; точные tinker/storage/migrate/seed команды из инструкции исполнены успешно. Meaning preservation: PASS; новые пользовательские ограничения сохранены. AGENTS.md отсутствует и не создавался.
  - При финальной проверке обнаружена автоматическая очистка старых профилей новым Debugbar. Debugbar отключён в .env/.env.example и PHPUnit; все 298 исходных файлов storage/debugbar из backup сверены/восстановлены без удаления других файлов. Повторный PHPUnit: 36 tests / 110 assertions OK, HTTP / 200, composer validate/audit OK. Отложенные бизнес-дефекты не исправлялись.

## Контрольные точки и откат

- После задач 1–3: воспроизводимый Docker toolchain, backup, изолированная test-БД; приложение ещё не считается перенесённым.
- После каждой задачи 4–9: согласованный код + composer.lock + версия образа; хранить восстанавливаемые копии вне дерева, без git commits.
- После 10–13: работающий веб-путь, повторный старт и инструкция. Проверки не отмечаются выполненными в ходе планирования.
- Откат: восстановить только собственные изменения конкретного шага и его lock/образ. Не использовать git reset --hard/clean и не затирать пользовательские изменения. Созданные volumes сохранять; возврат кода не восстанавливает данные. Перед возможной изменяющей данные миграцией снять dump отдельно, восстановление проверять в отдельной БД.

## Известные риски и границы готовности

- В `Debts::update` и `PaidDebts` встречается `find(...)->first()`; выбор первой записи может затронуть не того должника/операцию. Изменение balance и Transaction не объединено общей транзакцией; перенос debtor_id требует отдельной проверки обеих сторон. Это признаки существующих дефектов, а не доказанные результаты тестов.
- `UpdateUserPassword::handle` записывает случайную строку без видимого Hash::make/mutator. Восстановление пароля требует проверки end-to-end; доставка письма сама по себе не подтверждает возможность входа. Исправление существующих business/auth-дефектов выделяется отдельно при подтверждении; они не должны исчезать из списка ограничений.
- В AppServiceProvider есть binding классов профиля, отсутствующих в найденной структуре. Разрешение binding проверяется при boot/сценарии; менять его только по фактическому использованию.
- Совместимость Livewire 3 с Laravel 13 подтверждена metadata, но окончательная совместимость всего root/dependency набора не проверена solver. Любой неразрешённый solver или критический acceptance blocker останавливает соответствующий этап.
- Docker daemon, downloads/build и миграции пока не запускались. Перенос внешних данных и production deployment отсутствуют в объёме.

## Команды и источники

Каталог команд прочитан через `ai-factory commands --json` из корня проекта; `revision_sha256=e2e657d5b4b5556e4016cf3fe4b4cebfc791954a7c730de8ef2ae219667b4fcc`.

- `composer.json` SHA256 `b442e00ac09605e5fc8076e829697b81bcca23a9d15b854513cca527f40577c2`; `composer.json#/scripts/post-autoload-dump` declared/not_run, вызывает framework postAutoloadDump и `artisan package:discover`. Выполнять после проверки scripts и совместимого vendor; cwd проекта `/var/www/html` в app.
- `package.json` SHA256 `af41869e8b0ce6406e7d6c2ecb311b048722c8fd50f5ec46a81ee035b686b6bb`; `package.json#/scripts/production` unresolved/not_run: нет lock/packageManager. Сборку не считать обязательной до подтверждения потребителя; не угадывать npm/yarn.
- Проверки PHPUnit заданы в обоих `.github/workflows/*.yml`: `vendor/bin/phpunit`, cwd корень. После адаптации — `docker compose exec app vendor/bin/phpunit`; отдельная test-БД обязательна. Эти команды в ходе планирования не исполнялись.
- Новые команды Compose/Artisan/Composer не объявлены существующим task-runner; выполнить через app при реализации. Перед применением опций сверить help именно выбранного Composer. После изменений manifests обновить каталог/хеши.

Официальные источники, проверенные при планировании:

- [Политика поддержки Laravel](https://laravel.com/php/docs/13.x/releases): цель Laravel 13 совместима с PHP 8.3; сроки поддержки длиннее старых веток.
- Guides [8 → 9](https://laravel.com/docs/9.x/upgrade), [9 → 10](https://laravel.com/docs/10.x/upgrade), [10 → 11](https://laravel.com/docs/11.x/upgrade), [11 → 12](https://laravel.com/docs/12.x/upgrade), [12 → 13](https://laravel.com/php/docs/13.x/upgrade).
- [Livewire 3 upgrade guide](https://livewire.laravel.com/docs/3.x/upgrading) и [composer.json v3.8.15](https://raw.githubusercontent.com/livewire/livewire/v3.8.15/composer.json): поддержка Illuminate 13; API событий и интеграции Alpine требуют адаптации.
- [Docker Compose readiness](https://docs.docker.com/compose/how-tos/startup-order/): healthcheck и условие готовности БД.
- [PHP official image](https://hub.docker.com/_/php), [MySQL official image](https://hub.docker.com/_/mysql), [Mailpit Docker](https://mailpit.axllent.org/docs/install/docker/): основы образов, сети и локальной почты.

Meaning preservation: PASS — целевые версии, локальная новая база, порт, тесты, документация и запрет Git-операций сохранены; исследование не выдано за выполненную миграцию.
