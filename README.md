# 線上數位物品購物平台 (Digital Store Platform)

採用前後端分離架構開發的線上數位物品購物平台，支援「私有數位檔案即時下載」與「限量軟體序號自動發放」雙軌商品形態，並整合 **Laravel Sanctum（Bearer Token）** 會員認證與 **Spatie Laravel-permission** 角色權限控管（`customer` / `admin`）。

## 系統技術棧

* **後端框架**：Laravel 13 (PHP 8.3+)、RESTful API、Laravel Sanctum、Spatie Laravel-permission
* **前端框架**：Vue 3 (Composition API)、Vite、Tailwind CSS v4、Pinia、Vue Router、Axios
* **資料庫**：MySQL 8.0+
* **本地開發環境**：Windows Laragon (`http://digital-store-platform.test`)
* **未來規劃部署環境**：Debian 13 + Docker

---

## 專案目錄結構 (Monorepo)

```text
digital-store-platform/
├── backend/                  # Laravel 後端 API 專案
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   └── Models/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/api.php
│   └── storage/app/private/  # 受保護的私有數位商品檔案目錄
├── frontend/                 # Vue 3 前端 SPA 專案
│   ├── src/
│   │   ├── api/              # Axios 請求實例與攔截器設定
│   │   ├── composables/      # 共用組合式函式（Toast 通知、日夜模式切換）
│   │   ├── router/           # Vue Router 頁面路由與權限守衛
│   │   ├── stores/           # Pinia 狀態管理 (認證狀態、購物車持久化)
│   │   ├── utils/            # 金額格式化與 API 錯誤訊息解析
│   │   └── views/            # 前台大廳、登入／註冊、購物車、資產庫與管理後台頁面
│   └── vite.config.js        # Vite Proxy 跨域轉發設定
└── README.md
```

---

## 核心功能模組

### 1. 買家前台
* **會員認證**：支援註冊（自動賦予 `customer` 角色並登入）、登入與登出；未登入結帳會提示並導向登入頁（保留購物車內容），API 回傳 `401` 時自動清除本地 Token 並導向登入頁。
* **數位商品大廳**：支援商品分類篩選、關鍵字搜尋與分頁瀏覽，並動態計算限量序號型商品的剩餘可用庫存。
* **Pinia 購物車**：狀態自動同步至瀏覽器 `localStorage`。檔案下載型商品限制單次購買 1 份（前後端雙重驗證），限量序號型商品可依剩餘庫存調整購買數量。
* **模擬結帳與雙軌自動發貨**：透過資料庫交易（Transaction）與悲觀鎖（`lockForUpdate`）防止高併發超賣序號，付款完成後即時解鎖檔案下載權限並自動鎖定配發序號。
* **已購數位資產庫**：提供歷史訂單查詢、啟動序號一鍵複製，以及透過後端驗證購買紀錄後的私有檔案安全串流下載（自動帶入商品名稱作為下載檔名）。
* **黑白極簡介面與日／夜模式**：採用 Cloudflare 風格黑白極簡視覺與輕量 Toast 提示，右上角提供日／夜模式即時切換（自動讀取系統偏好並記憶於 `localStorage`）。

### 2. 管理員後台（僅限 `admin` 角色）
* **雙重權限保護**：前端路由守衛僅允許 `admin` 角色進入並顯示「管理後台」選單，後端 API 透過 `auth:sanctum` 與 `role:admin` middleware 雙重把關。
* **商品上下架與軟刪除管理**：支援新增檔案下載型（必傳檔案）或限量序號型商品、上傳實體檔案至私有目錄、一鍵切換上下架狀態，以及軟刪除與還原商品（保護歷史訂單關聯）。
* **序號庫存批次匯入**：支援多行文字輸入，自動過濾空白行與前後空白，一次批次寫入多組不重複啟動序號並即時更新可用庫存統計。

---

## 本地開發環境啟動步驟 (Windows Laragon)

### 一、 後端設定 (`backend/`)

1. 進入後端目錄並安裝 Composer 套件：
   ```powershell
   cd backend
   composer install
   ```

2. 複製環境設定檔並產生應用程式金鑰：
   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```

3. 設定 `.env` 資料庫連線資訊（請先於 MySQL 建立名為 `digital-store` 的資料庫）：
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=digital-store
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. 建立私有檔案資料夾、公開儲存軟連結，並執行資料表遷移與測試資料寫入（會建立 `customer` / `admin` 角色、兩組預設測試帳號、商品分類、測試電子書與待售序號）：
   ```powershell
   New-Item -ItemType Directory -Force storage\app\private\products | Out-Null
   php artisan storage:link
   php artisan migrate --seed
   ```
   `migrate:fresh` 會刪除資料庫中所有資料表；請勿在已有資料的資料庫執行。

   預設測試帳號：

   | 角色 | Email | 密碼 |
   | :--- | :--- | :--- |
   | 一般買家（`customer`） | `buyer@example.com` | `password` |
   | 管理員（`admin`） | `admin@example.com` | `password` |

5. 確認 Laragon 虛擬主機設定指向 `backend/public`，並可透過 `http://digital-store-platform.test` 正常存取。

### 二、 前端設定 (`frontend/`)

1. 開啟新終端機並進入前端目錄安裝依賴套件：
   ```powershell
   cd frontend
   npm install
   ```

2. 確認 `vite.config.js` 內的 `server.proxy` 已將 `/api` 與 `/storage` 指向 `http://digital-store-platform.test`。

3. 啟動 Vite 開發伺服器：
   ```powershell
   npm run dev
   ```
   開啟瀏覽器前往終端機顯示的本地網址（預設為 `http://localhost:5173`）即可開始使用。

---

## 資料庫核心架構

| 資料表名稱 | 用途說明 |
| :--- | :--- |
| `users` | 會員基本資料表（Laravel 預設欄位，透過 Spatie 關聯角色） |
| `personal_access_tokens` | Laravel Sanctum API Bearer Token 儲存表 |
| `roles` / `model_has_roles` 等 | Spatie Laravel-permission 角色與權限關聯資料表 |
| `categories` | 數位商品分類表 |
| `products` | 數位商品主表（區分 `file` 與 `serial_key` 形態，支援 `SoftDeletes`） |
| `orders` | 訂單主表（記錄訂單編號、總金額、付款狀態與時間） |
| `order_items` | 訂單明細表（保存結帳當下單價快照，並作為檔案下載權限驗證依據） |
| `product_serial_keys` | 限量序號庫存表（追蹤每組序號的售出狀態與所屬訂單明細） |

---

## API 端點清單

### 公開存取
* `POST /api/register` — 註冊新買家帳號（自動賦予 `customer` 角色並核發 Token）
* `POST /api/login` — 帳號密碼登入並核發 Bearer Token
* `GET /api/categories` — 取得所有商品分類
* `GET /api/products` — 取得上架商品清單（支援 `category_id`、`search`、`page`、`per_page`（1–50）查詢參數）
* `GET /api/products/{id}` — 取得單一上架商品詳情

### 需登入存取（`auth:sanctum`）
* `POST /api/logout` — 撤銷目前請求使用的 Bearer Token
* `GET /api/me` — 取得當前登入者資訊與角色清單
* `GET /api/orders` — 查詢當前登入者的歷史訂單與已配發之序號
* `POST /api/orders` — 送出購物車明細執行模擬結帳與自動發貨
* `GET /api/order-items/{id}/download` — 驗證訂單權限並串流下載私有數位檔案

### 管理後台（`auth:sanctum` + `role:admin`）
* `GET /api/admin/products` — 取得所有商品清單（含已軟刪除項目）與序號庫存統計
* `POST /api/admin/products` — 新增數位商品與上傳私有檔案 (`multipart/form-data`)
* `PATCH /api/admin/products/{id}/toggle` — 切換商品上下架狀態
* `POST /api/admin/products/{id}/keys` — 批次匯入多行序號庫存
* `DELETE /api/admin/products/{id}` — 軟刪除商品
* `PATCH /api/admin/products/{id}/restore` — 還原已軟刪除之商品

---

## 授權條款

本專題原始碼採用 [MIT License](./LICENSE) 開放授權。第三方套件、素材及其他外部內容不包含在本專題授權內，使用者應自行確認並遵守各自適用的授權條款。