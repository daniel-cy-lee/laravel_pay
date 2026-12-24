# 訂單管理系統（Laravel 10 + 綠界 ECPay 信用卡）

## 功能
- 前台：商品列表、購物車、結帳下單、訂單查詢、綠界信用卡付款（付款失敗可重新付款）
- 後台（/admin）：訂單列表（狀態統計、關鍵字／狀態／日期篩選）、訂單明細、狀態流轉（待付款→已付款→已出貨→已完成，可取消並歸還庫存）、主動向綠界查詢付款狀態、商品 CRUD
- 綠界：AIO 全方位金流 V5、CheckMacValue (SHA256) 產生與驗證、ReturnURL 背景通知（冪等、金額檢核）、OrderResultURL 導回、QueryTradeInfo 查詢

## 安裝
```bash
sudo apt install php8.1-xml php8.1-sqlite3   # Laravel/PHPUnit 需要 dom、xmlwriter
composer install
cp .env.example .env && php artisan key:generate
# 設定 .env 的 DB_*，然後：
php artisan migrate --seed
php artisan serve
```
後台帳號：`admin@example.com` / `password`

## Docker（建議）
不需在主機安裝 PHP 擴充套件；image 為 PHP 8.3 + Apache，含 gd、intl、zip、opcache、pdo_sqlite。

**開發**（原始碼以 bind mount 掛入，改完即生效；容器以你的 UID 執行，檔案權限不會亂）：
```bash
cp .env.example .env              # DB_CONNECTION=sqlite，DB_DATABASE 留空（預設 database/database.sqlite）
docker compose up -d              # app → http://localhost:8000，Mailpit → http://localhost:8025
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
```
- `.env` 不要設 `DB_DATABASE` 的主機絕對路徑，容器內找不到。
- compose 刻意不注入 `DB_*` 環境變數：真正的環境變數優先於 `phpunit.xml`，會讓測試的 RefreshDatabase 清掉開發 DB（`tests/CreatesApplication.php` 有防呆會拒絕執行）。
- UID 不是 1000 時：`UID=$(id -u) GID=$(id -g) docker compose up -d --build`
- ngrok 照舊 `ngrok http 8000`。

**正式**（`prod` target：無 dev 套件、OPcache、log 輸出到 stderr、SQLite 存在 `/data` volume）：
```bash
docker build --target prod -t order-system .
docker run --rm --entrypoint php order-system artisan key:generate --show   # 產生 APP_KEY
docker run -d -p 80:80 -v order-data:/data \
  -e APP_KEY=base64:... -e APP_URL=https://shop.example.com \
  -e ECPAY_MERCHANT_ID=... -e ECPAY_HASH_KEY=... -e ECPAY_HASH_IV=... -e ECPAY_STAGE=false \
  -e MAIL_HOST=... -e MAIL_FROM_ADDRESS=... \
  order-system
```
**Render**：容器檔案系統不會保留，每次部署／重啟／休眠喚醒後 `/data` 都會清空。需擇一：
- **外部 PostgreSQL**：在 Render 服務設定環境變數 `DB_CONNECTION=pgsql`、`DATABASE_URL=postgresql://user:pass@host/db?sslmode=require`（勿寫入 `.env.stage`）。
  首次在本機建立資料表與初始資料（只執行一次；重複執行會因管理員 email 重複而失敗）：
  ```bash
  docker run --rm --entrypoint php -e DB_CONNECTION=pgsql -e DATABASE_URL='postgresql://...' \
    order-system artisan migrate --seed --force
  ```
- **Render Persistent Disk**（付費方案）：Mount Path 設為 `/data`，繼續使用 SQLite，不需改環境變數。

啟動時會自動 `migrate --force` 並快取 config/route/view（`RUN_MIGRATIONS=false` 可關閉 migrate）。

## 綠界測試
- 測試特店：MerchantID `3002607`（已寫在 .env）
- 測試卡號：`4311-9522-2222-2222`，有效期限任一未來月年，CVV `222`，3D 驗證碼 `1234`
- **ReturnURL 必須是綠界連得到的公開網址**。本機開發可用 `ngrok http 8000`，把網址填入 `ECPAY_NOTIFY_BASE_URL`。
  沒設定也能測：付款完成後瀏覽器會經 OrderResultURL 導回並更新狀態，後台也可按「向綠界查詢」同步。
- 正式上線：改用正式的 MerchantID / HashKey / HashIV，並設 `ECPAY_STAGE=false`

## 主要檔案
- `app/Services/EcpayService.php`：綠界串接邏輯
- `app/Http/Controllers/EcpayController.php`：綠界回呼
- `app/Http/Controllers/Admin/OrderController.php`：後台訂單
- 測試：`php artisan test`
