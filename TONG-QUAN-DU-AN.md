# Tổng quan dự án: Hệ thống quản lý cửa hàng (Laravel 12)

> Tài liệu này dành cho người **chưa biết gì** về dự án. Đọc từ trên xuống, bạn sẽ hiểu: dự án làm gì, ai dùng, mỗi chức năng hoạt động ra sao, bấm nút nào thì chuyện gì xảy ra, và code nằm ở đâu.
>
> Các sơ đồ viết bằng **Mermaid**. GitHub và VS Code (cài extension *Markdown Preview Mermaid Support*) sẽ tự vẽ thành hình.

---

## Mục lục

0. [Dự án là gì?](#0-dự-án-là-gì)
1. [Tiêu chí 1: Đăng nhập, middleware và phân quyền theo role](#1-tiêu-chí-1-đăng-nhập-middleware-và-phân-quyền-theo-role)
2. [Tiêu chí 2: Quản lý người dùng và profile (admin)](#2-tiêu-chí-2-quản-lý-người-dùng-và-profile-admin)
3. [Tiêu chí 3: Quản lý danh mục sản phẩm (editor)](#3-tiêu-chí-3-quản-lý-danh-mục-sản-phẩm-editor)
4. [Tiêu chí 4: Quản lý sản phẩm có hình ảnh (editor)](#4-tiêu-chí-4-quản-lý-sản-phẩm-có-hình-ảnh-editor)
5. [Tiêu chí 5: Quản lý đơn hàng (editor)](#5-tiêu-chí-5-quản-lý-đơn-hàng-editor)
6. [Tiêu chí 6: Gửi mail khi cập nhật trạng thái đơn](#6-tiêu-chí-6-gửi-mail-khi-cập-nhật-trạng-thái-đơn)
7. [Tiêu chí 7: Chatbot hỗ trợ khách hàng](#7-tiêu-chí-7-chatbot-hỗ-trợ-khách-hàng)
8. [Phía khách hàng: đặt hàng, hủy đơn, thanh toán](#8-phía-khách-hàng-đặt-hàng-hủy-đơn-thanh-toán)
9. [Cơ sở dữ liệu](#9-cơ-sở-dữ-liệu)
10. [Cài đặt và chạy dự án](#10-cài-đặt-và-chạy-dự-án)
11. [Kiểm thử (test)](#11-kiểm-thử-test)
12. [Bảng thuật ngữ](#12-bảng-thuật-ngữ)

---

## 0. Dự án là gì?

Đây là một **website bán hàng có trang quản trị**:

- **Khách hàng** đăng ký tài khoản, đặt hàng, thanh toán (tiền mặt hoặc chuyển khoản QR), theo dõi đơn và hỏi chatbot.
- **Nhân viên (editor)** quản lý danh mục, sản phẩm và xử lý đơn hàng.
- **Quản trị viên (admin)** làm được mọi việc của editor, và thêm quản lý tài khoản người dùng.

### Công nghệ

| Thành phần | Dùng gì | Để làm gì |
|---|---|---|
| Backend | **Laravel 12** (PHP 8.3) | Xử lý logic, định tuyến (route), truy vấn dữ liệu |
| Database | **MySQL** (engine InnoDB) | Lưu người dùng, sản phẩm, đơn hàng... |
| Giao diện | **Blade** + **Tailwind CSS** + **Alpine.js** | Tạo trang HTML, định dạng giao diện, tương tác nhỏ (chatbot, đếm giờ) |
| AI | **laravel/ai** + **Google Gemini** | Chatbot hiểu câu hỏi tự nhiên |
| Mail | **Gmail SMTP** | Gửi email thông báo cho khách |
| Thanh toán | **SePay VietQR** | Tạo mã QR chuyển khoản, tự xác nhận khi nhận tiền |
| Test | **Pest** | Kiểm tra tự động các chức năng |

### Ba vai trò (role)

Mỗi tài khoản có cột `role` trong bảng `users`. Tài khoản mới đăng ký mặc định là `user`.

| Chức năng | `user` (khách) | `editor` (nhân viên) | `admin` (quản trị) |
|---|:-:|:-:|:-:|
| Đặt hàng, xem đơn của mình, hủy đơn, thanh toán | ✅ | ✅ | ✅ |
| Chatbot | ✅ | ✅ | ✅ |
| Quản lý danh mục | ❌ | ✅ | ✅ |
| Quản lý sản phẩm | ❌ | ✅ | ✅ |
| Quản lý đơn hàng (của mọi khách) | ❌ | ✅ | ✅ |
| Quản lý người dùng và profile | ❌ | ❌ | ✅ |

### Menu bên trái (sidebar) theo role

Menu được tạo trong `app/Helpers/MenuHelper.php`. Mỗi role chỉ **nhìn thấy** những mục mình được phép dùng:

```mermaid
flowchart LR
    subgraph Moi_nguoi["Mọi người đã đăng nhập"]
        D[Dashboard]
        MO[My Orders]
        NO[New Order]
    end
    subgraph Quan_ly["Management: chỉ admin và editor"]
        U["Users (chỉ admin)"]
        O[Orders]
        P[Products]
        C[Categories]
    end
```

> ⚠️ **Ẩn menu chưa phải là bảo mật.** Nếu một khách tự gõ địa chỉ `/products` lên trình duyệt, menu không thể chặn họ. Người chặn thật sự là **middleware** (xem Tiêu chí 1). Đây gọi là **hai lớp phân quyền**: lớp giao diện (ẩn nút) cho đẹp, lớp middleware để bảo vệ.

---

## 1. Tiêu chí 1: Đăng nhập, middleware và phân quyền theo role

### Ý nghĩa

- Biết **ai** đang dùng hệ thống (**xác thực**, *authentication*).
- Quyết định người đó **được làm gì** (**phân quyền**, *authorization*).
- Chặn tài khoản đã bị admin **khóa**.

### Middleware là gì?

**Middleware** là các "trạm kiểm soát" mà mọi request (yêu cầu từ trình duyệt) phải đi qua **trước khi** tới controller. Mỗi trạm có thể cho đi tiếp hoặc chặn lại.

Dự án dùng 3 trạm chính:

| Middleware | File | Kiểm tra gì | Nếu không đạt |
|---|---|---|---|
| `auth` | có sẵn trong Laravel | Đã đăng nhập chưa? | Chuyển về trang `/login` |
| `EnsureUserIsActive` | `app/Http/Middleware/EnsureUserIsActive.php` | Tài khoản còn hoạt động (`is_active = true`)? | Đăng xuất ngay, về `/login`, báo "Tài khoản của bạn đã bị khóa" |
| `CheckRole` | `app/Http/Middleware/CheckRole.php` | Role có nằm trong danh sách được phép không? | Lỗi **403**: "Bạn không có quyền truy cập chức năng này." |

### Sơ đồ: một request đi qua các trạm

```mermaid
flowchart TD
    A["Trình duyệt gửi request<br/>ví dụ: GET /products"] --> B{"EnsureUserIsActive<br/>Tài khoản bị khóa?"}
    B -- "Bị khóa" --> B1["Đăng xuất + về /login<br/>'Tài khoản đã bị khóa'"]
    B -- "Bình thường / chưa đăng nhập" --> C{"auth<br/>Đã đăng nhập?"}
    C -- "Chưa" --> C1["Chuyển về /login"]
    C -- "Rồi" --> D{"CheckRole:admin,editor<br/>Role hợp lệ?"}
    D -- "Không (role = user)" --> D1["Lỗi 403"]
    D -- "Có" --> E["ProductController@index<br/>Trả về trang danh sách sản phẩm"]
```

Trong `routes/web.php`, việc gắn trạm trông như sau:

```php
Route::resource('products', ProductController::class)
    ->middleware(CheckRole::class.':admin,editor');   // chỉ admin, editor

Route::resource('users', UserController::class)
    ->middleware(CheckRole::class.':admin');          // chỉ admin
```

### Màn hình đăng nhập (`/login`)

| Thành phần | Tác dụng |
|---|---|
| Ô **Email**, ô **Password** | Nhập thông tin đăng nhập |
| Ô **Keep me logged in** | Giữ đăng nhập lâu dài (cookie "nhớ tôi") |
| Nút **Sign In** | Gửi form tới `POST /login` |
| Link **Forgot password?** | Gửi email đặt lại mật khẩu |
| Link **Sign Up** | Sang trang đăng ký (tài khoản mới có role `user`) |

### Sơ đồ: chuyện gì xảy ra khi bấm "Sign In"

```mermaid
flowchart TD
    S["Bấm Sign In"] --> V{"Email, password<br/>đúng định dạng?"}
    V -- "Không" --> V1["Báo lỗi dưới ô nhập"]
    V -- "Có" --> R{"Sai quá 5 lần<br/>gần đây?"}
    R -- "Có" --> R1["Khóa tạm, báo<br/>'thử lại sau X giây'"]
    R -- "Không" --> P{"Email + mật khẩu<br/>khớp database?"}
    P -- "Không" --> P1["Báo 'sai thông tin', +1 lần sai"]
    P -- "Có" --> K{"is_active = true?"}
    K -- "Không" --> K1["Đăng xuất ngay<br/>Báo 'Tài khoản đã bị khóa'"]
    K -- "Có" --> H{"Role là gì?"}
    H -- "admin" --> H1["Trang Users"]
    H -- "editor" --> H2["Trang Orders"]
    H -- "user" --> H3["Trang My Orders"]
```

> Nếu trước đó người dùng định vào một trang cụ thể (ví dụ `/orders/5`) nhưng bị yêu cầu đăng nhập, thì sau khi đăng nhập Laravel đưa họ **về đúng trang đó** (hàm `redirect()->intended()`), thay vì trang mặc định của role.

**Code liên quan:** `app/Http/Controllers/Auth/LoginController.php`, `bootstrap/app.php` (đăng ký middleware), `routes/web.php`.

---

## 2. Tiêu chí 2: Quản lý người dùng và profile (admin)

### Ý nghĩa

Admin xem danh sách tài khoản, xem **hồ sơ** (profile) của từng người và sửa thông tin: đổi role (ví dụ thăng một khách lên editor), khóa hoặc mở khóa tài khoản, cập nhật họ tên, SĐT, địa chỉ...

Dữ liệu nằm ở 2 bảng:
- `users`: thông tin **tài khoản** (name, email, password, role, is_active)
- `profiles`: thông tin **cá nhân** (full_name, phone, gender, birthday, address, avatar)

Quan hệ giữa hai bảng là **một - một**: mỗi user có tối đa một profile.

### Màn hình và nút bấm

**Trang danh sách (`/users`):**

| Cột / Nút | Ý nghĩa |
|---|---|
| Name, Email, Role | Thông tin tài khoản |
| Status: **Active** / **Inactive** | Đang hoạt động hay đã bị khóa |
| Total orders | Số đơn người đó đã đặt |
| Created At / Updated At | Ngày tạo, ngày sửa gần nhất |
| 👁 **Xem Profile** | Mở trang chi tiết `/users/{id}` |
| ✏️ **Sửa User & Profile** | Mở form sửa `/users/{id}/edit` |

Danh sách chia trang (*pagination*), mỗi trang 10 người.

**Trang sửa (`/users/{id}/edit`):**

| Khu vực | Trường |
|---|---|
| Thông tin tài khoản | Name, Email, **Role** (User/Editor/Admin), **Status** (Active/Inactive) |
| Thông tin Profile | Họ tên đầy đủ, Số điện thoại, Giới tính (Nam/Nữ/Khác), Ngày sinh, Địa chỉ |
| Nút | **Update User** (lưu), **Cancel** (quay lại) |

### Sơ đồ: bấm "Update User"

```mermaid
sequenceDiagram
    actor Admin
    participant R as Route + CheckRole:admin
    participant F as UpdateUserRequest
    participant C as UserController@update
    participant DB as Database

    Admin->>R: PUT /users/5 (form)
    R->>F: Role là admin → cho qua
    F->>F: Kiểm tra dữ liệu (email hợp lệ, không trùng; role thuộc admin/editor/user...)
    alt Dữ liệu sai
        F-->>Admin: Quay lại form, hiện lỗi dưới từng ô
    else Dữ liệu đúng
        F->>C: Dữ liệu sạch
        C->>DB: UPDATE users (name, email, role, is_active)
        C->>DB: updateOrCreate profiles (chưa có thì tạo, có rồi thì sửa)
        C-->>Admin: Về /users, báo "User updated successfully"
    end
```

> **Khóa tài khoản có tác dụng ngay:** khi admin đặt Status = Inactive, nếu người đó đang đăng nhập thì ở lần bấm tiếp theo, middleware `EnsureUserIsActive` sẽ đăng xuất họ (xem Tiêu chí 1).

**Code liên quan:** `app/Http/Controllers/UserController.php`, `app/Http/Requests/UpdateUserRequest.php`, `resources/views/users/`.

---

## 3. Tiêu chí 3: Quản lý danh mục sản phẩm (editor)

### Ý nghĩa

**Danh mục** (category) dùng để **phân nhóm sản phẩm**, ví dụ Điện thoại, Laptop, Phụ kiện. Nhờ đó khách và nhân viên dễ tìm, dễ lọc.

Tại sao không cho nhập tên danh mục tự do trong từng sản phẩm? Vì người nhập sẽ gõ "Điện thoại", "dien thoai", "ĐT" lung tung. Khi danh mục là một **bảng riêng**, mọi người chỉ **chọn** từ danh sách có sẵn. Muốn đổi tên thì chỉ sửa **một chỗ**, và tất cả sản phẩm tự cập nhật theo.

**Quan hệ:** một danh mục có **nhiều** sản phẩm, một sản phẩm thuộc **một** danh mục (quan hệ **một - nhiều**). Vì vậy bảng `products` có cột `category_id` trỏ về `categories.id`.

### Màn hình và nút bấm

**Trang danh sách (`/categories`):**

| Thành phần | Tác dụng |
|---|---|
| Nút **+ Thêm danh mục** | Mở form tạo mới |
| Cột Tên danh mục | |
| Cột **Số sản phẩm** | Đếm số sản phẩm trong danh mục (dùng `withCount`, chỉ 1 câu SQL) |
| Nút **Sửa** | Mở form sửa tên |
| Nút **Xóa** | Hỏi xác nhận rồi xóa |

**Form tạo/sửa:** một ô **Tên danh mục**, nút **Tạo danh mục** (khi tạo) hoặc **Update** (khi sửa), và nút **Cancel**.

Ràng buộc dữ liệu (validation): bắt buộc nhập, tối đa 255 ký tự, **không trùng tên** với danh mục khác.

### Sơ đồ: bấm "Xóa" một danh mục

```mermaid
flowchart TD
    A["Bấm Xóa ở danh mục 'Laptop'"] --> B{"Hộp thoại xác nhận:<br/>'Các sản phẩm sẽ thành chưa phân loại'"}
    B -- "Hủy" --> B1["Không làm gì"]
    B -- "OK" --> C["Gửi DELETE /categories/2"]
    C --> D["CategoryController@destroy<br/>xóa dòng trong bảng categories"]
    D --> E["Database tự đặt category_id = NULL<br/>cho các sản phẩm thuộc 'Laptop'<br/>(khóa ngoại nullOnDelete)"]
    E --> F["Về /categories<br/>báo 'Đã xóa danh mục'"]
```

> **Vì sao chọn `NULL` mà không xóa luôn sản phẩm?** Xóa nhầm một danh mục mà mất luôn hàng chục sản phẩm (và lịch sử đơn hàng của chúng) thì quá nguy hiểm. Đặt `NULL` giúp sản phẩm vẫn còn, chỉ tạm thành "chưa phân loại".

**Code liên quan:** `app/Http/Controllers/CategoryController.php`, `app/Models/Category.php`, `resources/views/categories/`.

---

## 4. Tiêu chí 4: Quản lý sản phẩm có hình ảnh (editor)

### Ý nghĩa

Editor thêm, sửa, xóa sản phẩm: tên, **danh mục**, giá, số lượng tồn kho và **ảnh**. Trang sản phẩm **kết hợp với danh mục**: có bộ lọc theo danh mục, có nút nhảy sang trang quản lý danh mục, và khi thêm/sửa sản phẩm thì chọn danh mục từ danh sách thả xuống.

### Màn hình và nút bấm

**Trang danh sách (`/products`):**

| Thành phần | Tác dụng |
|---|---|
| Ô tìm kiếm *"Tìm theo mã hoặc tên sản phẩm..."* | Gõ `#12` để tìm theo mã, hoặc gõ một phần tên |
| Ô chọn **Tất cả danh mục** | Lọc sản phẩm theo một danh mục |
| Nút **Lọc** / **Xóa lọc** | Áp dụng hoặc bỏ bộ lọc |
| Nút **Quản lý danh mục** | Sang trang `/categories` |
| Nút **+ Thêm sản phẩm** | Mở form tạo mới |
| Cột: Ảnh, Mã SP, Tên, Danh mục, Giá bán, Tồn kho ("Hết hàng" nếu = 0), Số đơn đã đặt | Thông tin sản phẩm |
| ✏️ **Sửa sản phẩm** / 🗑 **Xóa sản phẩm** | Hành động trên từng dòng |

Sản phẩm mới nhất hiện đầu tiên, mỗi trang 10 sản phẩm. Bộ lọc được giữ lại khi chuyển trang (`withQueryString`).

**Form thêm/sửa:**

| Trường | Ràng buộc |
|---|---|
| Tên sản phẩm | Bắt buộc, tối đa 255 ký tự |
| Danh mục | Không bắt buộc; nếu chọn thì phải tồn tại trong bảng `categories` |
| Giá | Bắt buộc, số, ≥ 0 |
| Số lượng | Bắt buộc, số nguyên, ≥ 0 |
| Hình ảnh | Không bắt buộc; jpg/jpeg/png/webp, tối đa 2 MB |

### Ảnh được lưu như thế nào?

```mermaid
flowchart LR
    A["Editor chọn file ảnh"] --> B["Laravel lưu file vào<br/>storage/app/public/products/abc.jpg"]
    B --> C["Database chỉ lưu ĐƯỜNG DẪN<br/>products.image = 'products/abc.jpg'"]
    C --> D["View hiển thị<br/>asset('storage/products/abc.jpg')"]
    D --> E["public/storage là lối tắt (symlink)<br/>trỏ tới storage/app/public"]
```

- Database **không lưu ảnh**, chỉ lưu đường dẫn. Lưu file ảnh trong database sẽ làm database phình to và chậm.
- Trình duyệt chỉ truy cập được thư mục `public/`. Lệnh `php artisan storage:link` tạo **lối tắt** `public/storage` trỏ sang `storage/app/public`. Thiếu lối tắt này thì ảnh **không hiện**.
- Khi **sửa** sản phẩm và chọn ảnh mới, ảnh cũ bị xóa khỏi ổ đĩa. Khi **xóa** sản phẩm, ảnh của nó cũng bị xóa theo, tránh để lại file rác.

### Sơ đồ: bấm "Xóa sản phẩm"

```mermaid
flowchart TD
    A["Bấm Xóa sản phẩm"] --> B{"Sản phẩm đã nằm<br/>trong đơn hàng nào chưa?"}
    B -- "Rồi" --> B1["Không cho xóa<br/>'Không thể xóa sản phẩm đã tồn tại trong đơn hàng.'"]
    B -- "Chưa" --> C["Xóa file ảnh (nếu có)"]
    C --> D["Xóa dòng trong bảng products"]
    D --> E["Báo 'Product deleted successfully'"]
```

> **Vì sao chặn xóa?** Đơn hàng cũ cần biết khách đã mua sản phẩm gì. Xóa sản phẩm thì lịch sử đơn hàng bị hỏng.

**Code liên quan:** `app/Http/Controllers/ProductController.php`, `app/Models/Product.php`, `resources/views/products/`.

---

## 5. Tiêu chí 5: Quản lý đơn hàng (editor)

### Ý nghĩa

Khi khách đặt hàng, nhân viên cần **xem**, **xử lý** (duyệt hoặc hủy), **tra cứu** đơn theo ngày và trạng thái, và **biết khách là ai** để liên hệ hoặc giao hàng.

### Vòng đời của một đơn hàng

```mermaid
stateDiagram-v2
    [*] --> pending: Khách đặt hàng
    pending --> completed: Editor duyệt (giao xong)
    pending --> cancelled: Editor hủy / Khách tự hủy
    completed --> [*]
    cancelled --> [*]
    note right of pending
        Chỉ đơn pending mới được sửa.
        Đơn completed/cancelled bị khóa.
    end note
```

| Trạng thái | Màu | Ý nghĩa |
|---|---|---|
| `pending` | 🟡 vàng | Đang chờ xử lý |
| `completed` | 🟢 xanh | Đã hoàn thành |
| `cancelled` | 🔴 đỏ | Đã hủy (hàng được trả lại kho) |

### Màn hình và nút bấm

**Trang danh sách (`/orders`):**

| Thành phần | Tác dụng |
|---|---|
| Ô tìm *"Tìm theo mã đơn, tên hoặc email khách..."* | `#15` để tìm theo mã, hoặc gõ tên/email khách |
| Ô chọn **Tất cả trạng thái** / Pending / Completed / Cancelled | **Lọc theo trạng thái** |
| Hai ô ngày **Từ ngày**, **Đến ngày** | **Tìm đơn theo khoảng ngày đặt** |
| Nút **Lọc** / **Xóa lọc** | Áp dụng hoặc bỏ bộ lọc |
| Cột: Mã đơn, Khách (Name, Email), Số sản phẩm, Tổng tiền, Status, Thời gian đặt | |
| 👁 **Xem chi tiết** / ✏️ **Sửa đơn hàng** | Hành động trên từng dòng |

Danh sách luôn **sắp xếp từ mới đến cũ** (`orderBy('id', 'desc')`), mỗi trang 10 đơn. Các bộ lọc **kết hợp được với nhau**, ví dụ "đơn pending từ 01/12 đến 10/12 của khách tên Lan".

**Sơ đồ bộ lọc:**

```mermaid
flowchart LR
    A["Order::with('user')"] --> B{"Có chọn<br/>trạng thái?"}
    B -- "Có" --> B1["where status = ..."]
    B --> C{"Có Từ ngày?"}
    B1 --> C
    C -- "Có" --> C1["whereDate created_at >= ..."]
    C --> D{"Có Đến ngày?"}
    C1 --> D
    D -- "Có" --> D1["whereDate created_at <= ..."]
    D --> E{"Có từ khóa?"}
    D1 --> E
    E -- "Có" --> E1["mã đơn = ... HOẶC tên/email khách LIKE ..."]
    E --> F["orderBy id DESC → paginate 10"]
    E1 --> F
```

Mỗi điều kiện chỉ được thêm vào câu truy vấn **khi người dùng có nhập** (hàm `when()` của Laravel).

**Trang chi tiết (`/orders/{id}`):**
- **Thông tin đơn hàng:** ngày đặt, trạng thái, tổng tiền, phương thức thanh toán (COD/SePay) và tình trạng thanh toán.
- **Thông tin khách hàng:** họ tên, email, **số điện thoại**, **địa chỉ** (lấy từ profile), trạng thái tài khoản, ngày đăng ký. Admin có thêm link **"Xem hồ sơ khách hàng →"**.
- **Sản phẩm trong đơn:** tên, đơn giá **lúc mua**, số lượng, thành tiền.

> **Vì sao lưu "đơn giá lúc mua"?** Giá sản phẩm có thể thay đổi sau này. Đơn hàng phải giữ đúng giá tại thời điểm khách mua, nên giá được lưu riêng trong bảng trung gian `order_product`.

**Trang sửa (`/orders/{id}/edit`):**

| Thành phần | Tác dụng |
|---|---|
| Ô chọn **Status** | Đổi trạng thái. Đơn đã completed/cancelled thì ô này bị **khóa** |
| Ô **Số lượng** của từng sản phẩm | Sửa số lượng; nhập **0** để bỏ món khỏi đơn |
| Cột Tồn kho | Cho biết kho còn bao nhiêu |
| Nút **Update** | Lưu thay đổi |

### Sơ đồ: bấm "Update" trên trang sửa đơn

```mermaid
flowchart TD
    A["Bấm Update"] --> B["Mở transaction + khóa dòng đơn hàng<br/>(lockForUpdate: chống 2 người sửa cùng lúc)"]
    B --> C{"Đơn đang pending?"}
    C -- "Không" --> C1["Báo lỗi: không sửa được đơn đã xong/đã hủy"]
    C -- "Có" --> D{"Trạng thái mới?"}
    D -- "cancelled" --> E["Trả toàn bộ hàng về kho<br/>Nếu đã thanh toán → refunded"]
    D -- "pending / completed" --> F["Với từng sản phẩm: so số lượng mới và cũ<br/>tăng → trừ kho (đủ hàng mới cho)<br/>giảm → cộng lại kho<br/>= 0 → bỏ khỏi đơn"]
    F --> G["Tính lại tổng tiền"]
    G --> H{"completed và đơn COD?"}
    H -- "Có" --> H1["Đánh dấu đã thu tiền (paid)"]
    H -- "Không" --> I
    H1 --> I["Lưu đơn"]
    E --> I
    I --> J{"Trạng thái có đổi?"}
    J -- "Có" --> K["📧 Gửi mail cho khách (Tiêu chí 6)"]
    J -- "Không" --> L
    K --> L["Về /orders, báo thành công"]
```

> **Transaction** nghĩa là "tất cả hoặc không có gì": nếu giữa chừng có lỗi (ví dụ kho không đủ hàng) thì mọi thay đổi trước đó trong cùng transaction đều bị **hoàn tác**. Nhờ vậy kho và đơn hàng không bao giờ bị lệch nhau.

**Code liên quan:** `app/Http/Controllers/OrderController.php`, `app/Models/Order.php`, `resources/views/orders/`.

---

## 6. Tiêu chí 6: Gửi mail khi cập nhật trạng thái đơn

### Ý nghĩa

Khách không phải lúc nào cũng mở website để xem đơn. Khi đơn được **duyệt** hoặc **hủy**, hệ thống tự **gửi email** báo cho khách.

### Nội dung email

- Tiêu đề: **"Cập nhật trạng thái đơn hàng #31"**
- Lời chào theo tên khách
- Trạng thái **cũ → mới** (ví dụ `pending → completed`)
- Tổng tiền, phương thức thanh toán, tình trạng thanh toán
- Bảng sản phẩm: tên, số lượng, thành tiền

### Sơ đồ gửi mail

```mermaid
sequenceDiagram
    actor Editor
    participant C as OrderController@update
    participant M as OrderStatusUpdatedMail
    participant G as Gmail SMTP
    actor Khach as Khách hàng

    Editor->>C: Đổi trạng thái pending → completed
    C->>C: Lưu đơn (transaction)
    C->>C: Trạng thái có đổi? Khách có email?
    C->>M: Tạo mail (đơn mới nhất + trạng thái cũ)
    M->>M: Dựng HTML từ emails/order-status-updated.blade.php
    M->>G: Gửi qua SMTP (cổng 587)
    alt Gửi được
        G-->>Khach: 📧 Email vào hộp thư (có thể vào Spam)
        C-->>Editor: "Order updated successfully"
    else Lỗi (sai mật khẩu, mất mạng...)
        C->>C: Ghi lỗi vào storage/logs/laravel.log
        C-->>Editor: "Order updated successfully (chưa gửi được email...)"
    end
```

> **Gửi mail lỗi không làm hỏng việc cập nhật đơn.** Đơn đã được lưu trước khi gửi mail. Nếu mail lỗi, nhân viên chỉ thấy một lời nhắc, còn đơn vẫn đúng trạng thái.

### Cấu hình (trong file `.env`)

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email_gui@gmail.com      # tài khoản đăng nhập SMTP
MAIL_PASSWORD=app_password_16_ky_tu    # App Password của Google, viết liền không dấu cách
MAIL_FROM_ADDRESS="email_gui@gmail.com" # người gửi mà khách nhìn thấy
```

- `MAIL_MAILER=log` nghĩa là **không gửi thật**, chỉ ghi nội dung mail vào log. Chế độ này tiện khi phát triển.
- Mail được gửi tới **email của khách đặt đơn**, không phải email của người bấm nút.

**Code liên quan:** `app/Mail/OrderStatusUpdatedMail.php`, `resources/views/emails/order-status-updated.blade.php`, `OrderController@update`.

---

## 7. Tiêu chí 7: Chatbot hỗ trợ khách hàng

### Ý nghĩa

Khách hỏi bằng **tiếng Việt tự nhiên** ("có laptop nào dưới 15 triệu không?", "đơn của tôi tới đâu rồi?") và được trả lời ngay, không cần chờ nhân viên.

### Giao diện

- Một **nút tròn nổi ở góc màn hình**, có trên mọi trang khi đã đăng nhập. Bấm vào để mở khung chat.
- Khung chat gồm:

| Thành phần | Tác dụng |
|---|---|
| Lời chào "Xin chào {tên}!" | |
| Nút **+ Mới** | Bắt đầu cuộc trò chuyện mới (AI quên ngữ cảnh cũ) |
| Nút gợi ý nhanh **Xem sản phẩm**, **Đơn hàng của tôi**, **Thanh toán** | Gửi sẵn câu hỏi phổ biến |
| Ô nhập (tối đa 500 ký tự) + nút gửi | Hỏi tự do |

- Khi mở lại khung chat, **lịch sử cũ được tải lại** (tối đa 50 tin gần nhất).

### Cách chatbot hoạt động

AI (Gemini) **không tự nhìn được database**. Nó chỉ biết những gì các **tool** (công cụ) trả về. Tool là các hàm PHP mà AI được phép gọi:

| Tool | Làm gì | Bảo mật |
|---|---|---|
| `SearchProducts` | Tìm sản phẩm theo từ khóa/danh mục; trả về tên, giá, tồn kho | Chỉ đọc |
| `ListCategories` | Liệt kê danh mục và số sản phẩm | Chỉ đọc |
| `LookupMyOrders` | Tra đơn hàng **của chính người đang chat** | Không xem được đơn của người khác |

```mermaid
sequenceDiagram
    actor Khach as Khách
    participant W as Khung chat (Alpine.js)
    participant C as ChatbotController@ask
    participant AI as SupportBot (Gemini)
    participant T as Tool SearchProducts
    participant DB as Database

    Khach->>W: "Có laptop nào dưới 15 triệu?"
    W->>C: POST /chatbot/ask
    C->>C: Kiểm tra: ≤ 500 ký tự, ≤ 10 tin/phút
    C->>AI: Gửi câu hỏi + lịch sử hội thoại
    AI->>T: Gọi tool (category = "Laptop")
    T->>DB: SELECT sản phẩm...
    DB-->>T: Dell Inspiron 15.490.000đ, Lenovo 12.990.000đ...
    T-->>AI: Danh sách dạng chữ
    AI-->>C: "Shop có Lenovo IdeaPad Slim 3 giá 12.990.000đ..."
    C->>DB: Lưu tin nhắn (bảng agent_conversation_messages)
    C-->>W: {"reply": "..."}
    W-->>Khach: Hiện câu trả lời
```

### Khi AI gặp sự cố: chế độ dự phòng

```mermaid
flowchart TD
    A["Khách gửi câu hỏi"] --> B{"Có GEMINI_API_KEY<br/>trong .env?"}
    B -- "Không" --> F["Trả lời theo TỪ KHÓA<br/>(fallback: true)"]
    B -- "Có" --> C["Gọi Gemini"]
    C --> D{"Thành công?"}
    D -- "Có" --> E["Trả lời bằng AI"]
    D -- "Lỗi mạng / hết quota / lỗi SSL" --> G["Ghi lỗi vào log"] --> F
```

Nhờ chế độ dự phòng, khách **không bao giờ thấy trang lỗi**. Cái giá phải trả là khi AI hỏng, bot sẽ "kém thông minh" đi. Muốn biết bot đang dùng chế độ nào, mở DevTools (F12) → tab Network → request `ask`: nếu thấy `"fallback": true` thì bot đang trả lời theo từ khóa.

### Các quy tắc đã dạy cho AI (`instructions`)

- Chỉ trả lời về cửa hàng: sản phẩm, đơn hàng, thanh toán. Từ chối câu hỏi ngoài lề.
- **Không bịa**: phải gọi tool để lấy dữ liệu thật.
- Trả lời bằng văn bản thường, không dùng Markdown.

**Code liên quan:** `app/Ai/Agents/SupportBot.php`, `app/Ai/Tools/`, `app/Http/Controllers/ChatbotController.php`, `resources/views/components/chatbot.blade.php`, `config/ai.php`.

---

## 8. Phía khách hàng: đặt hàng, hủy đơn, thanh toán

Phần này không nằm trong 7 tiêu chí, nhưng nó **tạo ra đơn hàng** cho editor xử lý, nên cần hiểu để thấy toàn cảnh.

### Đặt hàng (`New Order` → `/my-orders/create`)

| Thành phần | Tác dụng |
|---|---|
| Ô **Chọn sản phẩm** | Chỉ hiện sản phẩm còn hàng |
| Ô **Số lượng** | ≥ 1 và không vượt tồn kho |
| Chọn **Thanh toán khi nhận hàng (COD)** | Trả tiền mặt khi nhận hàng |
| Chọn **Chuyển khoản QR Ngân hàng (SePay)** | Quét mã VietQR |
| Nút **Đặt hàng** / **Cancel** | |

```mermaid
flowchart TD
    A["Bấm Đặt hàng"] --> B["Transaction + khóa dòng sản phẩm"]
    B --> C{"Kho đủ hàng?"}
    C -- "Không" --> C1["Báo 'Số lượng không đủ'"]
    C -- "Có" --> D["Tạo đơn pending, unpaid<br/>Lưu giá lúc mua<br/>Trừ kho"]
    D --> E{"Phương thức?"}
    E -- "COD" --> F["Về My Orders<br/>'Đặt hàng COD thành công'"]
    E -- "SePay" --> G["Sang trang thanh toán QR"]
```

### Thanh toán SePay (`/my-orders/{id}/pay`)

- Trang hiện **mã QR** có sẵn số tiền và nội dung chuyển khoản `DH{mã đơn}` (ví dụ `DH31`), kèm thông tin chuyển khoản thủ công và nút copy.
- Có **đồng hồ đếm ngược 15 phút**. Cứ **3 giây** trang tự hỏi server "đơn đã thanh toán chưa?".
- Khi ngân hàng nhận tiền, **SePay gọi webhook** `POST /api/sepay/webhook`. Server tìm mã `DH31` trong nội dung, kiểm tra số tiền đủ, rồi đánh dấu đơn **đã thanh toán**. Trang QR tự chuyển sang trang chi tiết đơn.
- Nút **Mô phỏng nhận tiền SePay (Test Mode)**: giả lập thanh toán thành công để demo mà không cần chuyển tiền thật.

```mermaid
sequenceDiagram
    actor Khach as Khách
    participant P as Trang QR
    participant App as Ngân hàng của khách
    participant S as SePay
    participant W as Webhook /api/sepay/webhook
    participant DB as Database

    Khach->>App: Quét QR, chuyển tiền "DH31"
    App->>S: Tiền về tài khoản shop
    S->>W: POST (số tiền, nội dung "DH31")
    W->>W: Kiểm tra API key, tìm mã đơn, số tiền đủ?
    W->>DB: payment_status = paid
    loop mỗi 3 giây
        P->>DB: Đơn đã paid chưa?
    end
    P-->>Khach: "Đã thanh toán" → chuyển trang chi tiết
```

### Đơn hàng của tôi (`My Orders`)

- Danh sách **chỉ gồm đơn của chính mình**: tìm theo mã, lọc trạng thái, có cột thanh toán (**Đã TT** / **Chưa TT** / **Hoàn tiền**).
- Nút **Hủy đơn**: chỉ dùng được với đơn **pending**. Khi hủy, hàng trả về kho; nếu đã thanh toán thì đơn chuyển sang **refunded**.
- Nút **Thanh toán**: thanh toán lại các đơn chưa trả tiền.
- Nếu khách cố mở đơn của người khác bằng cách sửa số trên URL, hệ thống trả lỗi **403**.

---

## 9. Cơ sở dữ liệu

```mermaid
erDiagram
    users ||--o| profiles : "có 1"
    users ||--o{ orders : "đặt nhiều"
    categories ||--o{ products : "chứa nhiều"
    orders ||--|{ order_product : "gồm"
    products ||--o{ order_product : "nằm trong"
    users ||--o{ agent_conversations : "chat"
    agent_conversations ||--o{ agent_conversation_messages : "gồm"

    users {
        int id PK
        string name
        string email UK
        string password
        string role "admin | editor | user"
        bool is_active
    }
    profiles {
        int id PK
        int user_id FK
        string full_name
        string phone
        string gender
        date birthday
        string address
    }
    categories {
        int id PK
        string name UK
    }
    products {
        int id PK
        int category_id FK "NULL = chưa phân loại"
        string name
        string image "đường dẫn ảnh"
        int price
        int quantity "tồn kho"
    }
    orders {
        int id PK
        int user_id FK
        decimal total_price
        string status "pending | completed | cancelled"
        string payment_method "cod | sepay"
        string payment_status "unpaid | paid | refunded"
        datetime paid_at
    }
    order_product {
        int order_id FK
        int product_id FK
        int quantity
        int price "giá LÚC MUA"
    }
```

| Quan hệ | Loại | Khi xóa "cha" thì sao? |
|---|---|---|
| users → orders | Một - nhiều | Xóa user thì xóa luôn đơn của user đó (cascade) |
| categories → products | Một - nhiều | Xóa danh mục thì sản phẩm thành `category_id = NULL` |
| orders ↔ products | **Nhiều - nhiều**, qua bảng `order_product` | Một đơn có nhiều sản phẩm; một sản phẩm nằm trong nhiều đơn |

> Database dùng engine **InnoDB** (đặt trong `config/database.php`). Engine cũ **MyISAM** không hỗ trợ khóa ngoại, nên các quy tắc "khi xóa thì..." ở trên sẽ không có tác dụng.

---

## 10. Cài đặt và chạy dự án

```bash
# 1. Cài thư viện
composer install
npm install

# 2. Tạo file cấu hình
cp .env.example .env
php artisan key:generate
# → mở .env, điền DB_DATABASE, GEMINI_API_KEY, MAIL_* ...

# 3. Tạo bảng và dữ liệu mẫu (5 danh mục, 20 sản phẩm, 30 đơn, 10 user)
php artisan migrate --seed

# 4. Tạo lối tắt cho ảnh
php artisan storage:link

# 5. Chạy (mỗi lệnh một cửa sổ terminal)
php artisan serve
npm run dev
```

Mở trình duyệt tại http://127.0.0.1:8000. Các tài khoản mẫu có mật khẩu là `password`; xem email và role trong bảng `users`.

**Lưu ý riêng cho Windows/WAMP:**
- Muốn gọi được Gemini và Gmail qua HTTPS, `php.ini` phải trỏ tới file chứng chỉ:
  `curl.cainfo` và `openssl.cafile` = đường dẫn tới `cacert.pem` (tải từ https://curl.se/ca/cacert.pem).
- Lệnh `composer run dev` không chạy được trên Windows, vì công cụ xem log `pail` cần extension `pcntl` mà Windows không có. Hãy dùng 2 lệnh ở bước 5.

---

## 11. Kiểm thử (test)

Chạy toàn bộ: `php artisan test --compact` (43 test). Test dùng database SQLite tạm trong bộ nhớ, **không đụng tới dữ liệu thật**.

| File test | Kiểm tra |
|---|---|
| `tests/Feature/AccountAccessTest.php` | Mỗi role được đưa về đúng trang sau đăng nhập; tài khoản khóa không đăng nhập được; đang đăng nhập mà bị khóa thì bị đá ra; editor bị chặn khỏi trang Users |
| `tests/Feature/OrderManagementTest.php` | Trang chi tiết đơn hiện SĐT/địa chỉ khách; đổi trạng thái thì gửi mail; lọc đơn theo khoảng ngày + trạng thái |
| `tests/Feature/ChatbotTest.php` | Chưa đăng nhập không chat được; AI trả lời và nhớ lịch sử; không xem được lịch sử người khác; dự phòng khi không có key hoặc AI lỗi; giới hạn 500 ký tự, 10 tin/phút; tool chỉ trả về đơn của chính khách |
| `tests/Feature/Auth/*` | Đăng ký, đăng nhập, quên mật khẩu, xác minh email |

---

## 12. Bảng thuật ngữ

| Thuật ngữ | Giải thích ngắn |
|---|---|
| **Route** | Quy tắc "địa chỉ URL nào thì gọi hàm nào" (`routes/web.php`) |
| **Controller** | Lớp chứa logic xử lý request (`app/Http/Controllers`) |
| **Model / Eloquent** | Lớp đại diện cho một bảng; cho phép viết `Product::where(...)` thay vì SQL |
| **View / Blade** | File giao diện HTML có chèn dữ liệu (`resources/views`) |
| **Middleware** | Trạm kiểm soát chạy trước controller (đăng nhập, quyền, khóa tài khoản) |
| **Migration** | File mô tả cấu trúc bảng; chạy `php artisan migrate` để tạo bảng |
| **Seeder / Factory** | Tạo dữ liệu mẫu tự động |
| **Validation** | Kiểm tra dữ liệu người dùng gửi lên có hợp lệ không |
| **Route model binding** | Laravel tự đổi `{product}` trên URL thành đối tượng `Product` (không có thì báo 404) |
| **Eager loading (`with`)** | Nạp sẵn dữ liệu liên quan trong ít câu SQL, tránh lỗi **N+1** (mỗi dòng lại chạy thêm 1 câu SQL) |
| **Transaction** | Nhóm thao tác "tất cả hoặc không có gì" |
| **lockForUpdate** | Khóa dòng dữ liệu để 2 người không sửa cùng lúc |
| **CSRF** | Mã bảo vệ form khỏi bị trang web khác giả mạo (`@csrf`) |
| **403 / 404** | Không có quyền / Không tìm thấy |
| **SMTP** | Giao thức gửi email |
| **Webhook** | Dịch vụ bên ngoài (SePay) chủ động gọi vào server của mình để báo một sự kiện |
| **Tool (AI)** | Hàm PHP mà AI được phép gọi để lấy dữ liệu thật |
| **Fallback** | Phương án dự phòng khi cách chính bị lỗi |
