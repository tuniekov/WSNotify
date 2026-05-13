# WSNotify WebSocket Server

WebSocket сервер для системы уведомлений WSNotify с поддержкой множественных MODX сайтов.

## Установка

1. Установите зависимости:
```bash
npm install
```

2. Настройте конфигурацию в `config.json`:
```json
{
  "sites": {
    "default": {
      "name": "Default MODX Site",
      "url": "http://localhost",
      "api_key": "your-api-key-here",
      "enabled": true,
      "channels": []
    }
  }
}
```

3. Запустите сервер:
```bash
npm start
```

Или напрямую:
```bash
node wsnotifyserver.js
```

Для разработки с автоперезагрузкой:
```bash
npm run dev
```

## Конфигурация

### Настройка сайтов

В файле `config.json` добавьте ваши MODX сайты:

```json
{
  "sites": {
    "site1": {
      "name": "Мой сайт 1",
      "url": "http://site1.local",
      "api_key": "уникальный-api-ключ-1",
      "enabled": true,
      "channels": []
    },
    "site2": {
      "name": "Мой сайт 2", 
      "url": "http://site2.local",
      "api_key": "уникальный-api-ключ-2",
      "enabled": true,
      "channels": []
    }
  }
}
```

### Параметры сайта

- `name` - Название сайта для отображения
- `url` - URL сайта MODX (без слеша в конце)
- `api_key` - Уникальный API ключ для аутентификации
- `enabled` - Включен ли сайт (true/false)
- `channels` - Массив каналов (обновляется автоматически)

## API Endpoints

### POST /api/notify/:siteKey
Отправка уведомлений

**Параметры:**
- `api_key` - API ключ сайта
- `target_type` - Тип получателей: `users`, `groups`, `channels`, `anonymous`, `all`
- `targets` - Массив получателей (ID пользователей, названия групп, каналов)
- `data` - Данные уведомления

**Пример:**
```json
{
  "api_key": "your-api-key",
  "target_type": "users",
  "targets": [123, 456],
  "data": {
    "type": "notification",
    "event": "new_message",
    "message": "У вас новое сообщение!"
  }
}
```

### GET /api/stats/:siteKey
Получение статистики подключений

**Параметры:**
- `api_key` - API ключ сайта (в query string)

### POST /api/channels/:siteKey
Синхронизация каналов с MODX сайтом

**Параметры:**
- `api_key` - API ключ сайта

## WebSocket Пространства имен

Каждый MODX сайт работает в своем пространстве имен:
- `/default` - для сайта с ключом "default"
- `/site1` - для сайта с ключом "site1"
- и т.д.

## События WebSocket

### Клиент → Сервер

- `authenticate` - Аутентификация пользователя
- `subscribe_channels` - Подписка на каналы
- `unsubscribe_channels` - Отписка от каналов

### Сервер → Клиент

- `authenticated` - Успешная аутентификация
- `auth_error` - Ошибка аутентификации
- `notification` - Уведомление
- `subscribed` - Подтверждение подписки
- `unsubscribed` - Подтверждение отписки

## Комнаты WebSocket

Пользователи автоматически подписываются на комнаты:
- `user:{userId}` - Личные уведомления
- `group:{groupName}` - Уведомления для группы
- `channel:{channelName}` - Уведомления канала
- `anonymous` - Для неавторизованных пользователей

## Безопасность

- Каждый сайт изолирован в своем пространстве имен
- API ключи для аутентификации запросов
- CORS настраивается автоматически из конфигурации сайтов
- Валидация всех входящих данных

## Логирование

Сервер выводит логи в консоль:
- Подключения/отключения пользователей
- Аутентификация
- Отправка уведомлений
- Ошибки

## Мониторинг

Базовая информация о сервере доступна по адресу:
```
GET http://localhost:3100/
```

Статистика по сайту:
```
GET http://localhost:3100/api/stats/site1?api_key=your-api-key
```

## Требования

- Node.js 16+
- npm или yarn

## Зависимости

- `express` - HTTP сервер
- `socket.io` - WebSocket сервер
- `cors` - Настройка CORS
- `axios` - HTTP клиент для запросов к MODX

## Разработка

Для разработки используйте:
```bash
npm run dev
```

Это запустит сервер с автоперезагрузкой при изменении файлов.

---

# Шаблон применения WSNotify в MODX

Этот раздел — про **MODX-сторону** (как использовать сервис из php-классов и default.js модулей), а не про сам Node-сервер.

## Общая схема

- **Один канал на модуль.** Имя канала = имя модуля snake_case: `solid`, `lusya`, `excel_debet`, `material_error`.
- В **head-чанке** (`Head2`, id 143) уже стоит `[[!wsnotify_init]]` без параметров — он рендерится один раз на любой странице сайта, подключает Socket.IO + websocket-client.js + main.js и автоматически подписывает на каналы из БД с флагом `default=1`.
- **Канал на конкретной странице/в модуле подписывается через JS из default.js этого модуля** — не через параметры сниппета. Это даёт нулевую правку шаблонов при добавлении нового модуля.

## Каналы в БД (`wsnotify_channels`)

Поле `default`:
- `default=1` — авто-подписка для всех залогиненных юзеров (берётся `wsnotify_init` без параметров). Сюда — общесистемные toast-уведомления.
- `default=0` — подписка по запросу из JS модуля. Сюда — модульные каналы.

Пример:

| name | default | назначение |
|---|---|---|
| (имя общего) | 1 | общие toast'ы |
| solid | 0 | Solid: dfx_error, dfx_exported |
| lusya | 0 | Lusya: прогресс расчёта |
| excel_debet | 0 | Дебиторка: статусы |

## Серверная сторона — один метод в модуле

В php-классе модуля:

```php
class Lusya {
    private $channel = 'lusya';

    private function notify($message, $data = [], $event = 'notification') {
        $wsnotify = $this->modx->getService('wsnotify', 'WSNotify',
            MODX_CORE_PATH . 'components/wsnotify/model/');
        if (!$wsnotify) return false;
        return $wsnotify->sendToChannels([$this->channel], [
            'channel'   => $this->channel,
            'event'     => $event,
            'message'   => $message,
            'data'      => $data,
            'timestamp' => time(),
        ]);
    }
}
```

**Единый формат payload** — обязательное поле `channel` (для фильтрации на клиенте, когда подписан на несколько каналов), `event` (подтип события внутри канала), `message` (для toast/лога), `data` (произвольные данные модуля).

## Клиентская сторона — два сценария

### (1) Системное уведомление — нулевой JS
Если уведомление для **всех залогиненных юзеров** и достаточно обычного toast'а — слать на сервере в общий канал (`default=1`). На странице писать **ничего не нужно** — `wsnotify_init` уже автоматически подписан, встроенный `showNotification` отрисует toast.

### (2) Модульный канал — JS в default.js модуля

Когда модуль обновляет специфичный DOM (прогресс-бар, лог) — в `default.js` модуля.

**Важно:** `wsnotify_init` грузит socket.io + websocket-client + main.js через **динамический loader** (`createElement('script')`), а не синхронным `<script src>` — чтобы недоступный wsnotify-сервер не блокировал DOMContentLoaded на ~10 секунд (см. историю инцидента в коммите `005429f`). Это значит **`WSNotifyHelpers` появляется после DOM ready**.

Поэтому подписку оборачиваем в функцию и вызываем либо сразу (если уже есть), либо по событию `wsnotify:ready` которое диспатчит loader после успешной загрузки main.js:

```js
function setupMyModuleWSNotify() {
    WSNotifyHelpers.subscribeToChannel('lusya');
    WSNotifyHelpers.on('notification', function(data) {
        if (data.channel !== 'lusya') return;
        var mess = data.data;
        $('.lusya-outer .progress-bar')
            .css('width', mess.proc + '%')
            .html(mess.proc + '%');
        $('.lusya-outer .log').append(mess.log);
        $('.lusya-outer .message').html(mess.message);
    });
}
if (typeof WSNotifyHelpers !== 'undefined') {
    setupMyModuleWSNotify();
} else {
    document.addEventListener('wsnotify:ready', setupMyModuleWSNotify);
}
```

Прямой вызов `WSNotifyHelpers.subscribeToChannel(...)` без обёртки **не сработает** — на DOM ready helpers ещё нет.

Кому канал виден — решается **на уровне канала** (его подписка стоит в default.js модуля, а модуль подключается на странице/в шаблоне, доступном только нужным группам). Дополнительная проверка прав в подписке не нужна.

## Чеклист подключения нового модуля

1. Добавить запись в `wsnotify_channels` (`name='my_module', default=0`).
2. В php-классе модуля — приватный метод `notify($message, $data, $event)` (шаблон выше).
3. Заменить старые вызовы `gtsNotify->create_notify()->addPurposeGroups()->send()` на `$this->notify(...)`.
4. В `default.js` модуля — `setupMyModuleWSNotify()` функция с `WSNotifyHelpers.subscribeToChannel('my_module')` + `WSNotifyHelpers.on('notification', ...)` с фильтром `data.channel === 'my_module'`. Вызвать либо сразу (если `WSNotifyHelpers` уже есть), либо через `document.addEventListener('wsnotify:ready', setupMyModuleWSNotify)` — `wsnotify_init` грузит helpers динамически, на DOM ready их ещё нет.
5. Проверить системные настройки MODX: `wsnotify_enabled=1`, `wsnotify_websocket_url`, `wsnotify_site_key`, `wsnotify_api_key` совпадают с `WSNotifyServer/config.json`.

## Что НЕ использовать

- **`gtsNotify` + raw WS на 8081** (`V:\node\websocket\`) — legacy, выпиливается. Все потребители переводятся на WSNotify по этому шаблону.
- **Параметр `&channels=` в `[[!wsnotify_init]]`** на конкретной странице — не нужен. Подписка из JS модуля удобнее и не требует правки шаблонов.
- **Таблица `wsnotify_subscriptions`** — сейчас не используется. Подписки решаются на клиенте.
- **Старое DOM-событие `gtsnotifyprovider`** в default.js модулей — заменяется на `WSNotifyHelpers.on('notification', ...)`.
- **Прямой вызов `WSNotifyHelpers.xxx(...)` на DOM ready без проверки/fallback** — helpers грузятся динамически и появляются позже DOM ready. Без `wsnotify:ready` fallback подписка не отработает.

## Авто-reload pm2 под обновление серта (Windows Task Scheduler)

win-acme обновляет серт `office.vk-24.ru` примерно раз в 60 дней. pm2 держит старый серт в памяти ноды до перезапуска. Чтобы свежий серт автоматически подхватывался — `pm2 reload all` раз в 2 месяца.

В репе лежит [scripts/pm2-reload.bat](scripts/pm2-reload.bat) — пишет лог в `C:\logs\pm2-reload.log`.

Регистрация задачи на проде (PowerShell от того же юзера, что и pm2-демон):

```powershell
schtasks /Create `
  /TN "WSNotify cert refresh reload" `
  /TR "cmd /c \"C:\path\to\WSNotify\WSNotifyServer\scripts\pm2-reload.bat\"" `
  /SC MONTHLY /MO 2 /D 1 /ST 03:00 `
  /RL HIGHEST /F
```

(MONTHLY с интервалом 2 месяца, 1-го числа в 03:00; `/RL HIGHEST` — повышенные права чтобы pm2 видел процессы).

Альтернатива (если хочется привязки к факту renewal, а не расписанию) — `--installation script` в win-acme: вызывать `pm2-reload.bat` post-renewal hook'ом. Но это требует переконфигурации win-acme — обычно проще scheduled task.

Проверить что задача создана:
```powershell
schtasks /Query /TN "WSNotify cert refresh reload" /V /FO LIST
```

Тестовый запуск:
```powershell
schtasks /Run /TN "WSNotify cert refresh reload"
type C:\logs\pm2-reload.log
```

## Конфиг сервера и env-разделение

`WSNotifyServer/config.json` под `.gitignore` — на dev и проде он разный (серты, URL сайта, api_key). В репозитории лежит `config.example.json` как шаблон. При деплое нового окружения:
1. Скопировать `config.example.json` → `config.json`.
2. Прописать пути к сертам, url сайта, сгенерировать api_key.
3. Этот же api_key прописать в системной настройке MODX `wsnotify_api_key`.

## Уже мигрировано на WSNotify

| Модуль | Канал | Файлы | Принимающая страница |
|---|---|---|---|
| ExcelDebet | `excel_debet` | `core/components/exceldebet/model/exceldebet.class.php` + сниппет на странице с debug | страница «Дебиторка» |
| Lusya | `lusya` | `Extras/Lusya/core/components/lusya/model/lusya.class.php` + `Extras/Lusya/assets/components/lusya/js/web/default.js` | страницы Lusya (`.lusya-outer`) |
| Solid | `solid` | `public/excel_script/solid/excel_solid.class.php` (отправитель, дёргается из Excel) + `Extras/Smena/assets/components/smena/js/default.js` (приёмник, пишет в `.export-solid-log`) | сниппет `prepareTestSolid` (id 268) |

Каналы заведены в `wsnotify_channels`: `lusya` (id=1), `solid` (id=2). Оба `default=0` — подписка из default.js модуля.
