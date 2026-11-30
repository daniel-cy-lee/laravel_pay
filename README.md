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
