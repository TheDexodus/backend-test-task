# Backend Test Task

Symfony 6.4 REST-приложение с двумя эндпоинтами: расчёт цены и проведение покупки.

## Стек

- PHP 8.3, Symfony 6.4
- PostgreSQL 16, Doctrine ORM
- PHPUnit 12, PHPStan (level 8), PHP-CS-Fixer
- Docker Compose

## Запуск

Требуется Docker + `make`.

```bash
make init           # сборка контейнеров, composer install, запуск
make migrate        # применение миграций
make fixtures       # загрузка тестовых данных
```

После этого приложение доступно на `http://127.0.0.1:8337`.

Полезные команды:

```bash
make up             # поднять контейнеры
make down           # остановить и удалить (volume БД тоже)
make console        # bash внутри контейнера
make help           # все доступные цели
```

## Эндпоинты

### `POST /calculate-price`

Считает цену продукта с учётом купона и налога страны (по налоговому номеру).

```bash
curl -X POST http://127.0.0.1:8337/calculate-price \
  -H 'Content-Type: application/json' \
  -d '{"product": 1, "taxNumber": "DE123456789", "couponCode": "D15"}'
# {"price":"101.15"}
```

### `POST /purchase`

Считает цену, проводит оплату через выбранный платёжный процессор (`paypal` / `stripe`) и сохраняет покупку.

```bash
curl -X POST http://127.0.0.1:8337/purchase \
  -H 'Content-Type: application/json' \
  -d '{"product": 1, "taxNumber": "DE123456789", "couponCode": "D15", "paymentProcessor": "paypal"}'
# {"id":1,"price":"101.15"}
```

Готовые примеры запросов лежат в `requests.http`.

## Фикстуры

`make fixtures` загружает тестовые данные:

**Продукты:**

| id | Название  | Цена   |
|----|-----------|--------|
| 1  | Iphone    | 100.00 |
| 2  | Наушники  | 20.00  |
| 3  | Чехол     | 10.00  |

**Купоны:**

| Код  | Тип         | Значение |
|------|-------------|----------|
| P10  | процент     | 10%      |
| P100 | процент     | 100%     |
| D15  | фикс. сумма | 15.00 €  |
| D5   | фикс. сумма | 5.00 €   |

**Налоговые ставки:** Германия 19%, Италия 22%, Франция 20%, Греция 24%.

## Тестирование

```bash
make test           # PHPUnit (unit + WebTestCase)
make phpstan        # статический анализ, level 8
make cs             # проверка стиля (dry-run)
make cs-fix         # автоисправление стиля
make qa             # cs + phpstan + test
```
