# Uptime Monitor (bản tiếng Việt)

Ứng dụng kiểm tra website định kỳ, gửi cảnh báo khi website sập hoặc hoạt động lại, và tạo trang
trạng thái (status page) công khai.

**Công nghệ:** Laravel 13 (PHP >= 8.3), PostgreSQL 18, Redis, Horizon (hàng đợi), Reverb (WebSocket),
chạy trong Docker (image của Laravel Sail).

Bản gốc tiếng Anh: [README.md](README.md). Hướng dẫn triển khai chi tiết:
[docs/deployment.md](docs/deployment.md).

---

## Mục lục

1. [Yêu cầu](#1-yêu-cầu)
2. [Cài đặt lần đầu trên máy local](#2-cài-đặt-lần-đầu-trên-máy-local)
3. [Địa chỉ các dịch vụ local](#3-địa-chỉ-các-dịch-vụ-local)
4. [Lệnh dùng hằng ngày](#4-lệnh-dùng-hằng-ngày)
5. [Chạy test và format code](#5-chạy-test-và-format-code)
6. [Build frontend](#6-build-frontend)
7. [Triển khai production](#7-triển-khai-production)
8. [Mô tả các tính năng](#8-mô-tả-các-tính-năng)
9. [Lưu ý và xử lý sự cố](#9-lưu-ý-và-xử-lý-sự-cố)

---

## 1. Yêu cầu

- **Docker** có Compose.
- **Node.js** (để build CSS/JS).
- Không cần cài PHP hay Composer trên máy: chúng chạy trong container.

## 2. Cài đặt lần đầu trên máy local

### Thứ tự các bước (áp dụng cho mọi hệ điều hành)

```
1. Tạo file .env            → copy từ .env.example
2. Cài thư viện PHP         → composer chạy trong container (phải làm TRƯỚC bước build,
                              vì Dockerfile nằm trong vendor/laravel/sail)
3. Build image              → docker compose build laravel.test
4. Khởi động stack          → docker compose up -d
5. Tạo APP_KEY              → php artisan key:generate
6. Tạo bảng database        → php artisan migrate
7. Khởi động lại worker     → restart horizon, scheduler, reverb (để nhận APP_KEY mới)
8. Cài và build frontend    → npm install, npm run build
9. Mở http://localhost:8000
```

### Windows (PowerShell, chạy tại thư mục gốc của dự án)

```powershell
Copy-Item .env.example .env
docker run --rm -v "${PWD}:/app" -w /app composer:2 composer install --ignore-platform-reqs --no-scripts
docker compose build laravel.test
docker compose up -d
docker compose exec -u sail laravel.test php artisan key:generate
docker compose exec -u sail laravel.test php artisan migrate
docker compose restart horizon scheduler reverb
npm install
npm run build
```

### Linux (Linux Mint, Ubuntu)

Cài Docker kèm Compose plugin, rồi thêm user vào nhóm `docker` (đăng xuất rồi đăng nhập lại sau đó):

```bash
sudo apt install docker.io docker-compose-v2
sudo usermod -aG docker $USER
```

Cài Node.js bằng nvm hoặc repo NodeSource. Sau đó, tại thư mục gốc dự án:

```bash
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD:/app" -w /app composer:2 composer install --ignore-platform-reqs --no-scripts
docker compose build laravel.test
docker compose up -d
docker compose exec -u sail laravel.test php artisan key:generate
docker compose exec -u sail laravel.test php artisan migrate
docker compose restart horizon scheduler reverb
npm install
npm run build
```

Lưu ý trên Linux:

- `-u "$(id -u):$(id -g)"` giúp thư mục `vendor/` thuộc về bạn thay vì root.
- `WWWUSER` và `WWWGROUP` trong `.env` phải trùng với kết quả `id -u` và `id -g` (mặc định đều là
  `1000`), nếu không container sẽ không ghi được vào `storage/`.
- Trên Linux có thể dùng `./vendor/bin/sail`, ví dụ `./vendor/bin/sail artisan migrate`.

## 3. Địa chỉ các dịch vụ local

| Dịch vụ | Địa chỉ |
| --- | --- |
| Ứng dụng | http://localhost:8000 |
| Horizon (bảng theo dõi hàng đợi) | http://localhost:8000/horizon |
| Reverb (WebSocket) | `ws://localhost:8081` |
| Mailpit (xem email gửi đi khi dev) | http://localhost:8026 |
| PostgreSQL | `127.0.0.1:54320`, database `uptime`, user `sail`, mật khẩu `password` |
| Redis | `127.0.0.1:63790` |

- Đổi cổng trong `.env` (`APP_PORT`, các biến `FORWARD_*`). Khi đổi `APP_PORT` thì sửa `APP_URL`
  cho khớp.
- **Mở ứng dụng bằng `localhost`, không dùng `127.0.0.1`**: Reverb chỉ chấp nhận kết nối từ host
  trong `APP_URL`, nên dùng `127.0.0.1` sẽ mất cập nhật trạng thái trực tiếp.
- Khi đăng ký tài khoản ở local, email xác minh nằm trong Mailpit.

## 4. Lệnh dùng hằng ngày

```powershell
docker compose up -d                                             # khởi động
docker compose stop                                              # dừng, giữ dữ liệu
docker compose restart horizon                                   # sau khi sửa code job
docker compose logs -f horizon scheduler                         # xem log worker và scheduler
npm run dev                                                      # frontend tự reload khi sửa
```

Các container `horizon`, `scheduler` và `reverb` tự chạy cùng stack, nên job hàng đợi, tác vụ định
kỳ và cập nhật trực tiếp đều hoạt động mà không cần mở thêm terminal.

Chạy lệnh artisan bất kỳ:

```powershell
docker compose exec -T -u sail laravel.test php artisan <lệnh>
# ví dụ:
docker compose exec -T -u sail laravel.test php artisan route:list --except-vendor
docker compose exec -T -u sail laravel.test php artisan migrate
```

> Trên Windows, script `vendor/bin/sail` **không chạy được**. Ở đâu tài liệu ghi
> `vendor/bin/sail <lệnh>` thì thay bằng `docker compose exec -T -u sail laravel.test <lệnh>`.
> `npm` thì chạy trực tiếp trên máy.

## 5. Chạy test và format code

Test dùng PHPUnit và một database riêng tên `testing`, nên không ảnh hưởng dữ liệu dev.

```powershell
# Chạy toàn bộ test
docker compose exec -T -u sail laravel.test php artisan test --compact

# Chạy một file test
docker compose exec -T -u sail laravel.test php artisan test --compact tests/Feature/CheckMonitorTest.php

# Chạy một test theo tên
docker compose exec -T -u sail laravel.test php artisan test --compact --filter=testName

# Format code PHP (chạy sau mỗi lần sửa file PHP)
docker compose exec -T -u sail laravel.test ./vendor/bin/pint
```

Quy trình gợi ý trước khi commit:

```
1. Sửa code
2. Chạy pint            → code đúng chuẩn format
3. Chạy test liên quan  → xanh hết
4. Chạy toàn bộ test    → xanh hết
5. Nếu sửa job: docker compose restart horizon
```

## 6. Build frontend

```powershell
npm install        # cài thư viện JS (lần đầu hoặc khi package.json thay đổi)
npm run build      # build CSS/JS một lần
npm run dev        # chế độ dev, tự reload
```

Nếu sửa giao diện mà không thấy thay đổi, hoặc gặp lỗi `Unable to locate file in Vite manifest`,
chạy `npm run build` hoặc `npm run dev`.

## 7. Triển khai production

Mọi thứ chạy trên **một server Linux có Docker**: app, Horizon, scheduler, Reverb, PostgreSQL và
Redis. Caddy (có sẵn trong container web) tự lấy chứng chỉ HTTPS.

### Cần chuẩn bị

- Server RAM từ 2 GB, Docker với Compose 2.24 trở lên.
- Tên miền có bản ghi DNS trỏ về server.
- Mở cổng 80 và 443. Ngoài SSH, không cần mở gì thêm.
- Tài khoản nhà cung cấp email hỗ trợ SMTP.
- Đặt luật firewall ở bảng điều khiển của nhà cung cấp server: Docker bỏ qua `ufw` với các cổng
  được publish.

### Lần triển khai đầu tiên

```bash
git clone https://github.com/quangnhut/nhutnq-uptime-monitor.git
cd nhutnq-uptime-monitor
cp .env.production.example .env.production
chmod 600 .env.production
alias prod='docker compose -f compose.production.yaml --env-file .env.production'
```

Điền `.env.production` (`SERVER_NAME`, `APP_URL`, thông tin SMTP, `HORIZON_ALLOWED_EMAILS`, ...).
Tạo các giá trị bí mật ngay trên server:

```bash
echo "APP_KEY=base64:$(openssl rand -base64 32)"
openssl rand -hex 24    # DB_PASSWORD
openssl rand -hex 16    # REVERB_APP_KEY
openssl rand -hex 32    # REVERB_APP_SECRET
```

`DB_PASSWORD` chỉ dùng khi tạo database lần đầu. Đổi về sau thì phải chạy thêm `ALTER USER` trong
PostgreSQL.

Build và chạy:

```bash
prod build
prod up -d --wait
prod ps
```

Kiểm tra sau khi chạy:

```
1. Mở website
2. Đăng ký đúng tài khoản ghi trong HORIZON_ALLOWED_EMAILS
3. Mở link xác minh trong email
4. Kiểm tra /horizon mở được
```

### Cập nhật phiên bản mới

```bash
git pull
prod build
prod up -d --wait
```

Migration chạy trước. Nếu migration lỗi, các container app sẽ không khởi động; xem lỗi bằng
`prod logs migrate`. Website gián đoạn vài giây khi container khởi động lại.

### Sao lưu

Sao lưu hai thứ và giữ bản sao **ngoài server**:

1. File `.env.production`. Mất `APP_KEY` thì không giải mã được cấu hình cảnh báo.
2. Database:

```bash
prod exec -T pgsql sh -c 'pg_dump -U "$POSTGRES_USER" -Fc "$POSTGRES_DB"' > uptime-$(date +%F).dump
```

Thỉnh thoảng thử khôi phục vào một database riêng:

```bash
prod exec -T pgsql sh -c 'createdb -U "$POSTGRES_USER" restore_test \
  && pg_restore -U "$POSTGRES_USER" -d restore_test --no-owner' < uptime-2026-01-31.dump
prod exec -T pgsql sh -c 'dropdb -U "$POSTGRES_USER" restore_test'
```

### Giám sát chính ứng dụng này

Ứng dụng không thể tự báo khi chính server của nó sập. Hãy dùng một dịch vụ khác, đặt ở nơi khác,
kiểm tra `https://ten-mien-cua-ban/up`.

### Xem log

```bash
prod logs -f web horizon scheduler
```

## 8. Mô tả các tính năng

### Tài khoản

- **Đăng ký, đăng nhập, quên mật khẩu** (Laravel Fortify).
- **Xác minh email bắt buộc**: tài khoản mới phải mở link trong email mới dùng được ứng dụng.
- **Trang tài khoản** (`/account`): đổi tên, email và mật khẩu. Trang này mở được cả khi chưa xác
  minh, để người dùng sửa lại email nếu gõ nhầm.

### Nhóm (team) và thành viên

- Mỗi người dùng thuộc một nhóm. Monitor, kênh cảnh báo và trang trạng thái đều thuộc về nhóm, và
  chỉ thành viên nhóm mới xem hoặc sửa được.
- **Mời người vào nhóm** qua email. Người được mời mở link có chữ ký (signed URL) để tạo tài khoản
  và tham gia, kể cả khi chưa có tài khoản.
- **Vai trò:** `owner` (chủ nhóm) và `member` (thành viên). Chỉ owner mới xoá được thành viên, và
  owner không thể bị xoá, nên nhóm luôn có chủ.

### Monitor (kiểm tra website)

- Tạo monitor với: tên, URL, chu kỳ kiểm tra (mặc định 60 giây), thời gian chờ (mặc định 10 giây), mã HTTP mong đợi (mặc định 200), bật/tắt.
- **Từ khoá bắt buộc** (tuỳ chọn): trang phải chứa từ khoá này (không phân biệt hoa thường), nếu không thì tính là lỗi.
- **Cách kiểm tra:** mỗi phút scheduler tìm các monitor đến hạn và đưa job `CheckMonitor` vào hàng đợi. Job gửi request, lưu kết quả (mã HTTP, thời gian phản hồi, lỗi).
- **Trạng thái:** `pending` (chưa kiểm tra), `up` (hoạt động), `down` (sập). Cần **2 lần lỗi liên
  tiếp** mới chuyển sang `down`, tránh báo động giả.
- **Sự cố (incident):** khi monitor chuyển sang `down`, một sự cố được mở và cảnh báo được gửi. Khi
  hoạt động lại, sự cố được đóng và gửi thông báo đã phục hồi.
- **Trang chi tiết monitor:** lịch sử kiểm tra và sự cố của từng monitor.
- **Cập nhật trực tiếp:** trạng thái monitor đổi ngay trên trình duyệt qua Reverb (WebSocket),
  không cần tải lại trang.
- **Bảo mật:** chặn request tới địa chỉ nội bộ/private (chống SSRF), và giới hạn kích thước phản hồi
  để website lớn hoặc độc hại không làm treo worker.

### Cửa sổ bảo trì (maintenance window)

- Đặt khoảng thời gian bảo trì cho từng monitor. Trong thời gian đó, monitor vẫn được kiểm tra nhưng
  **không mở sự cố và không gửi cảnh báo**. Nếu website vẫn lỗi sau khi hết bảo trì, lần lỗi tiếp
  theo sẽ mở sự cố.

### Kênh cảnh báo (alert channel)

Ba loại kênh, gửi cảnh báo khi monitor sập, phục hồi, hoặc chứng chỉ SSL sắp hết hạn:

| Loại | Mô tả |
| --- | --- |
| **Email** | Chủ địa chỉ email phải bấm link xác nhận trước, rồi mới nhận cảnh báo. |
| **Telegram** | Gửi tin nhắn qua bot Telegram. |
| **Webhook** | Gửi JSON tới URL bất kỳ (ví dụ Slack). Có thể ký tin nhắn bằng secret: các header `webhook-id`, `webhook-timestamp`, `webhook-signature` (HMAC-SHA256, dạng `v1,...`) để bên nhận kiểm tra tính xác thực. URL webhook cũng phải là địa chỉ công khai. |

Chỉ các kênh **đã xác nhận** mới nhận cảnh báo. Cấu hình kênh được mã hoá bằng `APP_KEY`.

### Cảnh báo chứng chỉ SSL sắp hết hạn

- Mỗi ngày lúc 04:00 UTC (11:00 giờ Việt Nam), hệ thống kiểm tra chứng chỉ SSL của các monitor.
- Khi chứng chỉ còn **14 ngày hoặc ít hơn**, nhóm nhận cảnh báo **một lần**.

### Trang trạng thái công khai (status page)

- Tạo trang trạng thái gồm các monitor được chọn, xem tại `/status/{slug}`.
- Hiển thị **tỉ lệ uptime 30 ngày**. Người xem không cần đăng nhập, không dùng session hay cookie.
- Giới hạn 60 lượt truy cập/phút cho mỗi người xem.

### Tác vụ định kỳ (scheduler)

| Thời gian | Tác vụ |
| --- | --- |
| Mỗi phút | Đưa các monitor đến hạn vào hàng đợi để kiểm tra |
| 03:00 UTC (10:00 giờ Việt Nam) hằng ngày | Xoá kết quả kiểm tra cũ hơn 31 ngày |
| 04:00 UTC (11:00 giờ Việt Nam) hằng ngày | Kiểm tra chứng chỉ SSL |

### Horizon

- Bảng theo dõi hàng đợi tại `/horizon`. Ở production chỉ các email trong
  `HORIZON_ALLOWED_EMAILS` mới mở được.

### Health check

- `/up`: dùng cho dịch vụ giám sát bên ngoài kiểm tra chính ứng dụng này.

## 9. Lưu ý và xử lý sự cố

| Vấn đề | Cách xử lý |
| --- | --- |
| `docker compose build` báo không tìm thấy Dockerfile | Chạy bước `composer install` trước: Dockerfile nằm trong `vendor/laravel/sail`. |
| Sửa code job mà không có tác dụng | `docker compose restart horizon` |
| Trạng thái không cập nhật trực tiếp | Mở bằng `localhost` thay vì `127.0.0.1`; kiểm tra container `reverb` đang chạy. |
| Lỗi `Unable to locate file in Vite manifest` | `npm run build` hoặc `npm run dev` |
| Linux: container không ghi được `storage/` | Đặt `WWWUSER`/`WWWGROUP` trong `.env` bằng `id -u`/`id -g`. |
| Không nhận email khi dev | Xem trong Mailpit: http://localhost:8026 |
| Production: app không khởi động sau khi update | Xem `prod logs migrate` (migration lỗi). |
| `vendor/bin/sail` không chạy trên Windows | Dùng `docker compose exec -T -u sail laravel.test <lệnh>`. |
