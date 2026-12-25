# Polimer — документация проекта

> Интернет-магазин на 1С-Битрикс (polimer-vrn.ru).
> Документ поддерживается агентом: при изменениях в проекте — **обновлять этот файл**.

Последнее обновление: 2026-12-25 (локально забраны правки прода: 301 с демо-/about/, robots.txt, SEO отзывов)

## 1. Окружения

| Папка | Назначение | Боевой домен | Локально |
|---|---|---|---|
| `dev.polimer-vrn.ru/` | **Dev** — выкатываем сюда то, что делаем на локале; клиент смотрит и согласует | `dev.polimer-vrn.ru` | **http://polimer-vrn.local/** (или `.localhost`) |
| `polimer-vrn.ru/` | **Prod** — рабочий сайт; выкатываем после согласования на dev | `polimer-vrn.ru` | локально не поднимаем |

**Workflow:** локаль → remote-dev → согласование на `dev.polimer-vrn.ru` → деплой на prod (`polimer-vrn.ru`) на сервере.

На сервере оба сайта лежат в **одной базе** (`polimer_vrn_r_db`); в файловой системе — общие каталоги, симлинки и отдельные файлы.

## 2. Структура каталога

```
polimer/
├── dev.polimer-vrn.ru/     # dev-копия (git-репозиторий)
│   └── upload/             # медиафайлы (~17 ГБ), не в git
├── polimer-vrn.ru/         # prod-копия (локально без upload и без порта)
├── архивы/                 # бэкапы/архивы
├── DOCUMENTATION.md        # этот файл
├── scripts/
│   ├── start-dev.sh        # php-fpm + reload gateway :80
│   └── stop-dev.sh         # остановка php-fpm проекта
└── .local/                 # php-fpm 8.3 (не в git)
```

Локаль: общий nginx gateway на `:80` (`projects/.dev-gateway/sites/polimer-vrn.conf` + 1-diesel master).  
`upload/` лежит в `dev.polimer-vrn.ru/upload/`. На сервере у dev с 2026-12-23 своя папка `upload/`: копия prod без папок обмена 1С и `tmp`. До этого был симлинк на `../polimer-vrn.ru/upload`.

## 3. Платформа

| | |
|---|---|
| CMS | 1С-Битрикс (ядро с prod 2026-10-28): catalog **26.300.100**, sale **26.400.0**, iblock **26.0.0** |
| PHP | **8.3.36** на prod и dev (`short_open_tag=On` — обязательно). Модуль `zip` включён в `/opt/php83/conf.d/zip.ini`. Roundcube и phpMyAdmin панели тоже на **8.3.36**: пул `fastpanel2-apps`, сокет `/var/run/fastpanel2-apps.sock`, drop-in `/etc/systemd/system/fastpanel2-apps.service.d/php82-bailout.conf`. |
| БД | MySQL, схема `polimer_vrn_r_db` |
| Конфиг БД | `bitrix/.settings.php`, `bitrix/php_interface/dbconn.php` |

## 4. База данных

> **Важно:** prod (`polimer-vrn.ru`) всегда на своей схеме `polimer_vrn_r_db`.  
> Локаль и remote-dev переключаются отдельно и **не деплоятся через git** (`dbconn.php` / `.settings.php` в `.gitignore`).

### Активная БД для локали и remote-dev (с 2026-08-11)

| | Локаль | Remote-dev (`dev.polimer-vrn.ru`) |
|---|---|---|
| Host | `127.0.0.1` | `localhost` |
| Schema | `dev` | `dev` |
| Логин / пароль | `dev_usr` / `devdevdev` | `dev_usr` / `devdevdev` |
| Дамп | `polimer/polimer_vrn_r_db.sql.gz` (свежий с prod, 2026-09-26) | тот же дамп на сервере |

Конфиг локали: `dev.polimer-vrn.ru/bitrix/php_interface/dbconn.local.php` + `bitrix/.settings.php`  
(старые креды закомментированы в файлах — для отката).

Конфиг remote-dev правится **только на сервере** (`dbconn.php` / `.settings.php` в каталоге dev). Prod не трогать.

```bash
# Локальный импорт (свежий дамп с prod в корне polimer/)
mysql -u root -e "DROP DATABASE IF EXISTS \`dev\`; CREATE DATABASE \`dev\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
gunzip -c polimer_vrn_r_db.sql.gz \
  | mysql -u root --max_allowed_packet=512M --force dev

# Прогресс локального импорта
tail -f .local/run/mysql-import-dev.log
mysql -u root -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='dev'"
```

### Prod (не трогаем)

| | |
|---|---|
| Host | `localhost` (на сервере) |
| Schema | `polimer_vrn_r_db` |
| Логин | `polimer_mac` / `polimer_vrn__usr` (как в FastPanel) |

### Старая удалённая БД (fallback / откат локали)

| | |
|---|---|
| Host | `83.220.173.130` |
| Логин | `polimer_mac` |
| Схема | `polimer_vrn_r_db` |

```bash
./scripts/use-remote-db.sh            # вернуть удалённую БД в локальных конфигах
```

### Старая локальная БД (откат)

| | |
|---|---|
| Host | `127.0.0.1` |
| Логин | `polimer_local` / пароль `polimer_local` |
| Схема | `polimer_vrn_r_db` |
| Дамп | `polimer_vrn_r_db.sql` / `polimer_vrn_r_db-1.sql.gz` в корне проекта |

```bash
./scripts/setup-local-db.sh           # импорт старого дампа + переключение конфига
./scripts/setup-local-db.sh --background
tail -f .local/run/mysql-import.log
```

Конфиг: `bitrix/php_interface/dbconn.local.php` (локально) + `bitrix/.settings.php`.  
Резервная копия удалённого конфига: `.local/backup/`.  
Env: `.local/db.env` (активные значения + закомментированный откат).

## 5. Сервер и SSH

| | |
|---|---|
| IP | `83.220.173.130` |
| Панель | **FastPanel** |
| SSH-логин | **`root`** (не `polimer_mac`) |
| Git (GitHub) | https://github.com/bziksv/polimer (`dev` / `main`) |

### Пути на сервере

| Сайт | Домен | Каталог | Ветка git | Владелец файлов |
|---|---|---|---|---|
| Dev | `dev.polimer-vrn.ru` | `/var/www/polimer-vrn.ru/data/www/dev.polimer-vrn.ru` | `dev` | `polimer-vrn.ru:polimer-vrn.ru` |
| Prod | `polimer-vrn.ru` | `/var/www/polimer-vrn.ru/data/www/polimer-vrn.ru` | `main` | `polimer-vrn.ru:polimer-vrn.ru` |

`upload/` на dev — своя папка (с 2026-12-23), не симлинк. Новые файлы prod на dev сами не появляются; докопировать: `rsync -a --exclude=/1c_catalog/ --exclude=/1c_catalog_copy_askaron_pro1c/ --exclude=/tmp/ polimer-vrn.ru/upload/ dev.polimer-vrn.ru/upload/` из `/var/www/polimer-vrn.ru/data/www`.

### Вход с Mac без пароля

На Mac ключ: `~/.ssh/id_ed25519.pub` (тот же, что для GitHub).

**На сервере под root** (консоль FastPanel / VNC — не с Mac, пока IP в блоке):

```bash
mkdir -p /root/.ssh
chmod 700 /root/.ssh
echo 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIGYLkfOkq1DFP6vfJft/JT/4+U3ZM5lsrMLuHqtYSvKV stanislav-almamed-github' >> /root/.ssh/authorized_keys
chmod 600 /root/.ssh/authorized_keys

grep -q '^PubkeyAuthentication' /etc/ssh/sshd_config && \
  sed -i 's/^#\?PubkeyAuthentication.*/PubkeyAuthentication yes/' /etc/ssh/sshd_config || \
  echo 'PubkeyAuthentication yes' >> /etc/ssh/sshd_config
grep -q '^PermitRootLogin' /etc/ssh/sshd_config && \
  sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin prohibit-password/' /etc/ssh/sshd_config || \
  echo 'PermitRootLogin prohibit-password' >> /etc/ssh/sshd_config
systemctl reload sshd
```

**На Mac:**

```bash
ssh root@83.220.173.130
```

`ssh-copy-id polimer_mac@...` **не использовать** — неверный пользователь и лишние попытки пароля → бан.

### Fail2ban и блокировки SSH

На сервере стоит **fail2ban** (jail `sshd`). При частых неудачных попытках IP режется **до пароля**:

```
kex_exchange_identification: Connection closed by remote host
```

**Что пробовали — не помогло сразу:**
- `systemctl reload sshd` — не снимает бан IP
- смена IP (раздача с телефона) — иногда тоже не помогает, если root/SSH временно в жёстком блоке или ключ ещё не в `/root/.ssh/`

**IP разработки (whitelist):**

| IP | Сеть |
|---|---|
| `31.210.223.140` | домашний Wi‑Fi |
| `185.117.0.100` | раздача / другая сеть |

На сервере под root:

```bash
fail2ban-client status sshd
fail2ban-client unban 31.210.223.140
fail2ban-client unban 185.117.0.100
fail2ban-client set sshd addignoreip 31.210.223.140
fail2ban-client set sshd addignoreip 185.117.0.100
```

Текущий внешний IP Mac: `curl ifconfig.me`

**Типичные ошибки:**
- ключ положили в `/.ssh/` вместо **`/root/.ssh/`** (когда `getent passwd polimer_mac` вернул пустой Home)
- `chown polimer_mac:polimer_mac` — пользователя не существует
- долбить SSH с Mac во время бана — бан продлевается

**FastPanel:** если SSH с Mac не пускает — зайти через **терминал/консоль в панели** (root), настроить ключ и fail2ban там. Перезагрузка только `sshd` бан не снимает.

### Статика: короткий 404

`local/nginx/static-missing-404.conf` подключён из `*.includes` prod и dev (`/etc/nginx/fastpanel2-sites/polimer-vrn.ru/`), чтобы смена PHP в FastPanel не снимала правило при перезаписи vhost. Отсутствующие `jpg/png/gif/webp/svg/css/js/ico/woff` nginx закрывает сам (`try_files =404`). В Apache и в страницу «не найдено» Битрикса такие запросы не попадают. Файл, который есть на диске, по-прежнему отдаёт nginx. `pdf`, `xml`, `zip` и остальные типы из старого списка по-прежнему идут в `@fallback`.

### Поиск: лимит одинаковой фразы

Зона `polimer_search_q` задана в `/etc/nginx/conf.d/polimer-search-zone.conf` (http-контекст, общая для nginx). Раньше она была только в prod-vhost: при смене PHP FastPanel перезаписывал vhost, зона пропадала, а dev продолжал ссылаться на неё — `nginx -t` падал с `zero size shared memory zone "polimer_search_q"`. `local/nginx/search-query-limit.conf` подключён из `*.includes` prod и dev. На `/search`, `/search/` и `/search/index.php` одна и та же фраза (`$arg_q`) пропускается примерно 2 раза в секунду, плюс короткий burst 4; дальше nginx отдаёт 503 и не зовёт Apache. Другая фраза считается отдельно. Пустой запрос не лимитируется.

Запись фраз в `b_search_phrase` выключена: опция модуля search `stat_phrase=N` (`local/tools/disable-search-phrase-stat.php`). Сама таблица не очищалась.

### Таймауты обмена 1С

Шаг `mode=import` на dev обрывался с 504 ровно через 60 с. До 2026-12-22 директивы ниже не были заданы: nginx `proxy_*_timeout` и Apache `Timeout` работали по 60 с, `FcgidBusyTimeout` — 300 с. 2026-12-22 выставлено 600 с. Настройки действуют и на prod, и на dev.

nginx, отдельно для каждого сайта:

- prod: `/etc/nginx/fastpanel2-sites/polimer-vrn.ru/polimer-vrn.ru.includes`
- dev: `/etc/nginx/fastpanel2-sites/polimer-vrn.ru/dev.polimer-vrn.ru.includes`

```nginx
proxy_connect_timeout 600;
proxy_send_timeout 600;
proxy_read_timeout 600;   # на dev с 2026-12-25 — 6000
```

2026-12-25 на dev шаги `mode=import` с `goods_1_101` обрывались ответом 504 ровно через 600 с, поэтому в dev-vhost `proxy_read_timeout` поднят до 6000. Бэкап: `dev.polimer-vrn.ru.includes.bak-20261225`. На prod осталось 600.

Apache, общие для prod и dev:

- `Timeout 600` в `/etc/httpd/conf.d/zz-polimer-timeout.conf`
- `FcgidBusyTimeout 600` в `/etc/httpd/conf.d/zz-polimer-fcgid.conf`

PHP сегодня не менялся. У prod и dev свои файлы, лимиты одинаковые: `post_max_size` и `upload_max_filesize` = `100M`, `memory_limit` = `1000M`, `max_execution_time` = `10800`.

- prod: `/var/www/polimer-vrn.ru/data/php-bin/polimer-vrn.ru/php.ini`
- dev: `/var/www/polimer-vrn.ru/data/php-bin/dev.polimer-vrn.ru/php.ini`

Уже стояло и для обмена достаточно: nginx `client_max_body_size 100m`, `IPCCommTimeout 1800`, `FcgidMaxRequestLen 1073741824`. В Битриксе `1C_USE_ZIP = Y`, `1C_FILE_SIZE_LIMIT = 204800`, `1C_INTERVAL = 15`.

`fastcgi_read_timeout` на обмен не влияет: nginx проксирует в Apache, а не в FastCGI. `FcgidProcessLifeTime` на обрыв шага обмена не влияет.

### Папка обмена 1С на dev

Пока `upload/` у dev был симлинком на prod, `upload/1c_catalog` был общим. Шаг `init` очищает эту папку, и обмен на одном сайте стирал архив, который в этот момент заливался на другой. 1С отвечала «Ошибка распаковки архива». 22.12.2026 так упали все 45 пакетов, у которых во время заливки на dev был `init` на prod.

С 2026-12-23 у dev своя папка `upload/`, поэтому `upload/1c_catalog` и копии askaron у dev и prod раздельные. `bitrix/admin/1c_exchange.php` штатный.

## 6. Запуск локально

```bash
cd /Users/stanislav/Documents/projects/polimer
./scripts/start-dev.sh    # nginx + php-fpm 8.3
./scripts/stop-dev.sh     # остановка
```

| URL | Сайт |
|---|---|
| http://polimer-vrn.localhost/ | локаль (без `/etc/hosts`) |
| http://polimer-vrn.local/ | локаль (после записи в hosts) |

```bash
# один раз для .local:
sudo sh -c 'echo "127.0.0.1  polimer-vrn.local" >> /etc/hosts'

curl -sS -o /dev/null -w "dev HTTP %{http_code}\n" http://polimer-vrn.localhost/
```

Gateway должен быть запущен: `/Users/stanislav/Documents/projects/1-diesel/local/start.sh`

## 7. Порты других проектов (~/Documents/projects)

Локаль Polimer — **без своего порта**, через shared `:80` (`polimer-vrn.local`). Старый **8084** больше не используется.

## 8. Git и деплой

| | |
|---|---|
| Репозиторий | https://github.com/bziksv/polimer |
| Remote (Mac) | `git@github.com:bziksv/polimer.git` (SSH) |
| Remote (сервер) | `https://github.com/bziksv/polimer.git` (HTTPS) |
| Git в проекте | `dev.polimer-vrn.ru/.git` |
| Ветка `dev` | разработка → dev-сервер |
| Ветка `main` | prod после согласования |

> **Важно:** старый репозиторий `neeil1990/polimer-vrn.ru` **снят с prod** (2026-07-14). Dev и prod используют только `bziksv/polimer`.

> **Правило выката:** при команде «выкати в гит на dev и/или prod» — **всё через git** (commit → push → pull на сервере). Запрещены `scp` / `rsync` / копирование отдельных файлов на сервер.

### Локально → dev

```bash
cd dev.polimer-vrn.ru
git add … && git commit -m "…"
git push origin dev
```

На сервере dev:

```bash
ssh root@83.220.173.130
cd /var/www/polimer-vrn.ru/data/www/dev.polimer-vrn.ru
git pull origin dev
find . ! -user polimer-vrn.ru -exec chown -h polimer-vrn.ru:polimer-vrn.ru {} +
rm -rf bitrix/cache/* bitrix/managed_cache/*
```

### dev → prod (после согласования клиентом)

**1. Обновить `main` на GitHub:**

```bash
cd dev.polimer-vrn.ru
git push origin dev:main
```

**2. Выкат на prod:**

```bash
ssh root@83.220.173.130
cd /var/www/polimer-vrn.ru/data/www/polimer-vrn.ru
git pull origin main
chown -R polimer-vrn.ru:polimer-vrn.ru .
rm -rf bitrix/cache/* bitrix/managed_cache/*
```

**3. Проверка:**

```bash
curl -sS -o /dev/null -w "prod HTTP %{http_code}\n" https://polimer-vrn.ru/
```

### Откат prod

```bash
cd /var/www/polimer-vrn.ru/data/www/polimer-vrn.ru
git log --oneline -5          # выбрать коммит
git reset --hard <commit>
chown -R polimer-vrn.ru:polimer-vrn.ru .
rm -rf bitrix/cache/* bitrix/managed_cache/*
```

Точка отката до миграции git (2026-07-14): `472856b`.

### Не в git (не коммитить)

| Путь | Почему |
|---|---|
| `bitrix/.settings.php` | конфиг БД/кэша, свой на каждом окружении |
| `bitrix/php_interface/dbconn.php` | конфиг БД |
| `bitrix/php_interface/recaptcha_secret.php` | Secret Key Google reCAPTCHA (см. `.example`) |
| `upload/` | медиа ~17 ГБ |
| `.htaccess` | серверные правила |

### Google reCAPTCHA

| | |
|---|---|
| Site Key (в git) | `POLIMER_RECAPTCHA_SITE_KEY` в `bitrix/php_interface/init.php` |
| Secret Key (не в git) | `bitrix/php_interface/recaptcha_secret.php` ← копия с `recaptcha_secret.php.example` |
| JS | `window.POLIMER_RECAPTCHA_SITEKEY` в `header.php` |
| Проверка | `polimerVerifyGoogleRecaptcha()` — siteverify Google; без Secret — только «токен не пустой» |

Актуальный Site Key (с 2026-07, ключ Дениса): `6LfAz1YtAAAAAMPXRZUxo38fvpz__MlOHs7DBA41`.

### Раздел «Новости»

Инфоблок **7** (`news`). Публичные страницы: `/news/` и `/news/#ELEMENT_CODE#/`. В верхнем меню пункт «Новости» стоит сразу после «О компании» (`.top.menu.php`). В `robots.txt` путь `/news/` пока закрыт.

### Файлы раздела оплаты (в git)

| Путь | Содержание |
|---|---|
| `payment/about-sbp/` | информационная страница про СБП |
| `payment/about-split/` | информационная страница про Яндекс Сплит |
| `payment/.access.php` | права доступа Bitrix для раздела |

### Workflow (кратко)

1. Локально → commit/push в `dev`
2. `git pull origin dev` на dev-сервере
3. Клиент согласовал → `git push origin dev:main` → `git pull origin main` на prod

**Последний выкат prod:** `19844a8` — меню каталога V6, мобильные правки (2026-07-14).

## 9. Шаблоны и ключевые изменения

| Что | Где |
|---|---|
| Меню каталога **V6** (единственный вариант) | `bitrix/templates/main/components/bitrix/catalog.section.list/top-menu-catalog-v6/` |
| Подключение меню | `bitrix/templates/main/header.php` → шаблон `top-menu-catalog-v6` |
| Кастомные стили | `bitrix/templates/main/css/custom.css` |
| Отступы текста слайдера на главной | как на metprof-vrn.ru: `padding: 0 0 0 20px`, заголовок `margin: 17px 0`; до 1319px заголовок `10px 0` и текст `margin-bottom: 25px`; до 659px `padding: 0 10px 0 0`. Правила в `template_styles.css` и `css/custom.css` |
| Мобильная вёрстка отзывов | `bitrix/templates/main/components/bitrix/news.list/reviews/style.css` |
| Публичные характеристики (карточка + сравнение) | `bitrix/php_interface/polimer_catalog_props.php` — все заполненные свойства, кроме Avito/Ozon/маркетплейс/служебных |
| Экспорт Яндекс: фильтр по складам | `bitrix/php_interface/include/catalog_export/yandex_{setup,run}.php` + `polimer_yandex_export_stock.php` |

### Экспорт Яндекс — склады и мин. остаток (2026-09-25)

В настройках любого профиля типа **Yandex** (`Магазин → Настройки → Экспорт данных`) есть блок **«Фильтр по складам (Полимер)»**:

- отметить один или несколько складов;
- задать **минимальное суммарное количество** (по умолчанию 1).

В фид попадают только товары/ТП, у которых сумма `AMOUNT` по выбранным складам ≥ порога. Если склады не отмечены — поведение как раньше (все доступные по галке «только в наличии»).

**2026-09-28 (Яндекс Товары):** если склады выбраны, в каждый `<offer>` дополнительно пишутся:
- `<available>true|false</available>`
- `<quantity>N</quantity>` — сумма остатков по выбранным складам (целое)
- атрибут `date` у `<yml_catalog>` — RFC 3339 с зоной `Europe/Moscow` (например `2026-09-28T21:40:00+03:00`)

**2026-10-12 (Директ):** без галок складов `date` снова как у Bitrix (`Y-m-d H:i`). Перед публикацией проверяем, что во временном `*_sections` есть `<shop>` и `<categories>` — иначе не перезаписываем фид (сломанный начинался с `</categories>`). У профилей **обязан быть разный** `SETUP_FILE_NAME` (профили 2 и 14 раньше писали в один `yandex_673665.php`).

| ID | Назначение | Файл | Склады |
|---|---|---|---|
| **2** | Директ (боевой, Денис) | `yandex_673665.php` | нет |
| **12** | Яндекс Товары | `yandex_614749.php` | 8/5/3/6, мин. 1 |
| **14** | Директ тест | `yandex_direct_test_14.php` | можно галки |

Профиль **№12**: агент `PreGenerateExport(12)` каждые 7 ч. Эксперименты со складами — только на **14**, не на 2.

Переключатель вариантов меню (`catalog-menu-switcher`) и страница `/catalog-menu-preview/` **удалены** (2026-07-14).

## 10. Промпт описания товара (для клиента / AI)

Универсальный промпт (вместо старых двух: JSON + HTML):

[opisanie-tovara-universal.md](/Users/stanislav/Documents/projects/polimer/prompts/opisanie-tovara-universal.md)

Клиент заполняет блок **«ВХОДНЫЕ ДАННЫЕ»** в начале, отдаёт в DeepSeek/Qwen → на выходе HTML для `DETAIL_TEXT` в Bitrix. CSS-классы уже в `custom.css` (`.product-description`, `.specs-grid`, …).

## 11. Аудит картинок каталога

| | |
|---|---|
| URL (локально) | http://polimer-vrn.localhost/tools/catalog-image-audit.php |
| CLI-сборка | `php tools/catalog-image-audit-build.php` (на сервере: `/opt/php82/bin/php -d short_open_tag=On tools/catalog-image-audit-build.php`) |
| Логика | `bitrix/php_interface/polimer_catalog_image_audit.php` |
| Кэш | `bitrix/cache/polimer/catalog_image_audit.json` (24 ч) |

На prod **не собирать отчёт через браузер в синхронном запросе** — nginx обрывает через ~60 с (504). Кнопка «Обновить отчёт» запускает фоновую CLI-сборку через `/opt/php82/bin/php` (не php-cgi).

Если зависло «Идёт пересборка» без прогресса:
```bash
ssh root@83.220.173.130
cd /var/www/polimer-vrn.ru/data/www/polimer-vrn.ru
rm -f bitrix/cache/polimer/catalog_image_audit.lock
nohup /opt/php82/bin/php -d short_open_tag=On tools/catalog-image-audit-build.php >> bitrix/cache/polimer/catalog_image_audit_build.log 2>&1 &
tail -f bitrix/cache/polimer/catalog_image_audit_build.log
```

Доступ: localhost; авторизованный пользователь из группы «Администраторы» или с правом редактирования каталога; либо `?token=...` (env `POLIMER_AUDIT_TOKEN`).

Приоритеты (сверху вниз): **срочно** (нет файла / <150px) → **очень важно** (<220px, экстремальные пропорции, большие отступы) → **важно** (letterbox, много пустого поля) → **средне** (отступы >8%).

Параметры: `?refresh=1` пересборка, `?format=json`, `?priority=high`, `?min_score=450`, `?q=название`.

## 12. Каталог и инфоблоки 1С

> **2026-09-16:** зафиксировать текущий [dev.polimer-vrn.ru](https://dev.polimer-vrn.ru/) — сейчас выгружается новая 1С, каталоги с инфоблока могут быть другими, чем на prod.

Сайт **всегда** читает каталог из **IBLOCK 21** (`define("IBLOCK_CATALOG", 21)` в `init.php`; то же в `catalog/index.php` и меню V6). Тип `1c_catalog`, бренды — IBLOCK 28.

1С при обмене может завести **новый** инфоблок «Основной каталог товаров» (уже есть мёртвые 39 и 40 с другими XML_ID). Код сам на него не переключится.

**Снимок 2026-09-16 ~14:00 MSK** (HTML + деревья разделов): `архивы/catalog-snapshot-2026-09-16/`.

На тот момент remote-dev и prod уже разошлись:

| | Dev (`dev`) | Prod (`polimer_vrn_r_db`) |
|---|---|---|
| IBLOCK 21 имя | Товары 1С | Основной каталог товаров |
| XML_ID | `1c_catalog-f87e6b5e-f319-432e-9552-47ff4bc70cfc` | тот же |
| Активных разделов / товаров | 1 / 1 | 727 / 11832 |
| SKU | 22 (старый) **и 41 (новый)** | только 22 |
| Корни 21 | 1153/1492/1496 **выкл.**; живой корень **3876** (конвекторы) | 1153/1492/1496 **вкл.**; 3876 — подраздел сантехники |

## 13. SEO (2026-09-19)

- На всех страницах шаблона: canonical на `https://polimer-vrn.ru`, Open Graph и Schema.org `OnlineStore` + `WebSite` (поиск по сайту). На карточке товара — `Product` с ценой, наличием и фото; в разделе каталога — `ItemList`. На главной по-прежнему видимый H1 «Компания ООО «Полимер»».
- `robots.txt`: `Disallow: /ozon/` и `Disallow: /catalog/detail.php`. `/catalog/detail.php` — 301 на `/catalog/`. С прода 2026-12-25 локально: `/about/` и `/sale/` открыты, картинки `/upload/` разрешены. `*.pdf`, `*.xls` не менялись.
- `.htaccess`: 301 с демо-страниц `/about/contacts/`, `/about/delivery/`, `/about/howto/`, `/about/guaranty/` на рабочие разделы. На странице `/about/reviews/` заданы title и description.
- Модуль `darneo.ozon` удалён (2026-09-19): снят с prod и remote-dev, таблицы `darneo_ozon_*` дропнуты, cron выгрузок снят. Публичная папка `/ozon/`, компоненты и шаблон уходят вместе с кодом.
- Карта сайта: в настройках SEO-модуля каталоги `/ozon/` и `/ordercheck/` и файл `/catalog/detail.php` исключены; текущий `sitemap-files.xml` на проде почищен.

## 14. Корзина и остатки (2026-10-06)

На каталоге `QUANTITY_TRACE` по умолчанию выключен — Bitrix сам не режет количество. Проверка остатка (`b_catalog_product.QUANTITY`) своя:

- `/ajax/add.php` — не добавляет больше, чем остаток минус уже лежащее в корзине;
- `/ajax/change_count.php` — количество в корзине не больше остатка;
- `/personal/cart/` и ajax-корзина — старые позиции режутся по текущему остатку (с сообщением);
- оформление `/personal/order/make/` **не** режет и **не** блокирует по `QUANTITY`: самовывоз с другого склада разрешён. `OnSaleOrderBeforeSaved` через `AddEventHandler` ломал `sale.order.ajax` (PHP 8 TypeError → 500) — снят 2026-10-06;
- самовывоз: если на выбранном пункте не хватает, а на другом складе есть — модалка «Продолжить / Назад» и пометка у позиции (срок не считаем). Пометка держится и на последнем шаге оформления. На remote-dev и prod с 2026-10-07.

## 15. Локации (2026-10-15)

Город **«Воронеж-45»** (`b_sale_location.ID=683`, CODE `0000296628`) скрыт из выбора при заказе: переименован в «п/о 394045 (не выбирать)», убран из поискового индекса локаций (`b_sale_loc_search_*`). Сделано в БД local/remote-dev/`polimer_vrn_r_db`. Настоящий **Воронеж** (`ID=679`) не трогали.

## 16. Похожие / Для подключения (2026-11-03)

На карточке товара блок `news.list` / `same-product` («Товары со схожими характеристиками») по умолчанию без изменений.

Опционально на **разделе** каталога (iblock 21):

| UF | Тип | Смысл |
|---|---|---|
| `UF_SPLIT_RELATED` | boolean | Включить разделение блоков |
| `UF_ACCESSORIES_SECTION` | iblock_section (multiple) | Разделы для блока «Для подключения» |

Логика (`init.php`: `polimerGetRelatedSplitConfig`, `polimerGetAccessoryProductIds`): подъём от раздела товара вверх; при галке — «Похожие» из раздела с галкой (напр. `1929` Радиаторы), «Для подключения» из привязанных разделов.

Старт: раздел **1929** + комплектующие **1364** и **1373**. Создание UF и включение:

```bash
php -d short_open_tag=On local/tools/setup-related-split-uf.php
```

Фильтр по диаметру подключения (¾ vs ½) — следующий этап, не сделан.

